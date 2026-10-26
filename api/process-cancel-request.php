<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$appt_id = Sanitizer::int($_POST['appointment_id'] ?? 0);
if (!$appt_id) {
    json_error('Invalid appointment.');
}

$stmt = db()->prepare(
    'SELECT a.*, s.name AS service_name, s.price,
            p.id AS payment_id, p.p_status AS payment_status, p.method AS pay_method,
            p.amount, p.xendit_payment_id,
            u.id AS patient_id_col, u.email AS patient_email,
            u.first_name AS patient_first, u.last_name AS patient_last
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     WHERE a.id = ?'
);
$stmt->execute([$appt_id]);
$appt = $stmt->fetch();

if (!$appt) {
    json_error('Appointment not found.');
}

if ($appt['a_status'] !== 'cancel_requested') {
    json_error('This appointment has no pending cancellation request.');
}

$admin = current_user();
$payment_status = $appt['payment_status'] ?? 'unpaid';
$payment_method = $appt['pay_method'] ?? '';
$is_paid_online = $payment_status === 'paid' && $payment_method === 'online';

try {
    db()->beginTransaction();

    if ($is_paid_online) {
        if (empty($appt['xendit_payment_id'])) {
            throw new RuntimeException('This payment has no Xendit payment ID yet, so a refund cannot be created.');
        }

        xendit_create_refund(
            (int) round((float) $appt['amount']),
            (string) $appt['xendit_payment_id'],
            'REQUESTED_BY_CUSTOMER',
            (string) ($appt['cancel_reason'] ?? '')
        );
    } else {
        if ($payment_status === 'paid' && !empty($appt['payment_id'])) {
            db()->prepare(
                'UPDATE payments
                 SET p_status = "refunded"
                 WHERE id = ?'
            )->execute([$appt['payment_id']]);
        }

        db()->prepare(
            'UPDATE appointments
             SET a_status = "cancelled", cancelled_by = ?, cancelled_at = NOW()
             WHERE id = ?'
        )->execute([$admin['id'], $appt_id]);
    }

    db()->commit();

    if ($is_paid_online) {
        json_success('Refund request sent to Xendit. The appointment will be cancelled once Xendit confirms the refund.');
    }

    $patient = [
        'id' => $appt['patient_id_col'],
        'email' => $appt['patient_email'],
        'first_name' => $appt['patient_first'],
        'last_name' => $appt['patient_last'],
    ];
    $service = [
        'name' => $appt['service_name'],
        'price' => $appt['price'],
    ];
    $cancelled_by = [
        'id' => $admin['id'],
        'role' => 'admin',
        'first_name' => $admin['first_name'],
        'last_name' => $admin['last_name'],
    ];

    Notifier::booking_cancelled(
        $appt,
        $patient,
        $service,
        $cancelled_by,
        $appt['cancel_reason'] ?? 'Approved cancellation request'
    );

    if ($payment_status === 'paid') {
        Notifier::refund_completed($patient, $appt, $service);
    }

    json_success(
        $payment_status === 'paid'
            ? 'Refund marked completed and appointment cancelled.'
            : 'Cancellation approved successfully.'
    );
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }

    if (IS_LOCAL) {
        error_log('Process cancel request error: ' . $e->getMessage());
    }

    $message = $payment_method === 'online'
        ? 'Unable to process Xendit refund: ' . $e->getMessage()
        : 'Something went wrong. Please try again.';

    json_error($message, 500);
}

