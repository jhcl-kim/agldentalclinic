<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_patient();

$appt_id = Sanitizer::int($_GET['appointment_id'] ?? 0);
$status = Sanitizer::enum($_GET['status'] ?? '', ['paid', 'cash', 'failed']);

if (!$appt_id) {
    redirect(BASE_URL . '/patient/dashboard.php');
}

$stmt = db()->prepare(
    'SELECT a.*, s.name AS service_name, s.price,
            p.p_status AS payment_status, p.xendit_payment_id, p.xendit_link_id, p.xendit_source
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     WHERE a.id = ? AND a.patient_id = ?'
);
$stmt->execute([$appt_id, current_user()['id']]);
$appt = $stmt->fetch();

if (!$appt) {
    redirect(BASE_URL . '/patient/dashboard.php');
}

$payment_status = $appt['payment_status'] ?? 'unpaid';
$appointment_status = $appt['a_status'] ?? 'pending';
$payment_method = $appt['payment_method'] ?? '';

if (
    $status === 'paid'
    && $payment_method === 'online'
    && $payment_status !== 'paid'
    && !empty($appt['xendit_link_id'])
) {
    try {
        $invoice = xendit_get_invoice((string) $appt['xendit_link_id']);
        $invoice_status = strtoupper((string) ($invoice['status'] ?? ''));

        if ($invoice_status === 'PAID') {
            db()->beginTransaction();

            db()->prepare(
                'UPDATE payments
                 SET p_status = "paid",
                     paid_at = COALESCE(paid_at, NOW()),
                     xendit_payment_id = COALESCE(NULLIF(?, ""), xendit_payment_id),
                     xendit_source = COALESCE(NULLIF(?, ""), xendit_source)
                 WHERE appointment_id = ?'
            )->execute([
                (string) ($invoice['payment_id'] ?? $appt['xendit_payment_id'] ?? ''),
                (string) ($invoice['payment_channel'] ?? $invoice['payment_method'] ?? $appt['xendit_source'] ?? ''),
                $appt_id,
            ]);

            db()->prepare(
                'UPDATE appointments
                 SET a_status = "confirmed"
                 WHERE id = ? AND a_status IN ("pending", "confirmed")'
            )->execute([$appt_id]);

            db()->commit();

            $stmt->execute([$appt_id, current_user()['id']]);
            $appt = $stmt->fetch();
            $payment_status = $appt['payment_status'] ?? 'unpaid';
            $appointment_status = $appt['a_status'] ?? 'pending';
        }
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }

        if (IS_LOCAL) {
            error_log('Xendit invoice reconciliation failed: ' . $e->getMessage());
        }
    }
}

if ($status === 'cash') {
    flash('success', 'Appointment booked successfully. Your booking is pending until the clinic receives your cash payment.');
} elseif ($payment_status === 'paid' && $appointment_status === 'confirmed') {
    flash('success', 'Payment successful. Your appointment is now confirmed.');
} elseif ($status === 'paid') {
    flash('success', 'Payment was received. We are finalizing your booking confirmation now.');
} elseif ($status === 'failed') {
    flash('error', 'Online payment was not completed. Your booking is still pending payment for up to 2 hours.');
} elseif ($payment_method === 'online' && $payment_status !== 'paid') {
    flash('error', 'Your booking is still pending online payment. You can pay now, switch to cash, or it will cancel automatically after 2 hours.');
} else {
    flash('success', 'Booking status updated.');
}

redirect(BASE_URL . '/patient/dashboard.php');

