<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_patient();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$appt_id = Sanitizer::int($_POST['appointment_id'] ?? 0);
$target_method = Sanitizer::enum($_POST['payment_method'] ?? '', ['cash']);
$patient_id = current_user()['id'];

if (!$appt_id) {
    json_error('Invalid appointment.');
}

if (!$target_method) {
    json_error('Invalid payment method.');
}

$stmt = db()->prepare(
    'SELECT a.id, a.patient_id, a.a_status, a.payment_method,
            p.id AS payment_id, p.p_status AS payment_status
     FROM appointments a
     LEFT JOIN payments p ON p.appointment_id = a.id
     WHERE a.id = ? AND a.patient_id = ?'
);
$stmt->execute([$appt_id, $patient_id]);
$appt = $stmt->fetch();

if (!$appt) {
    json_error('Appointment not found.', 404);
}

$payment_status = $appt['payment_status'] ?? 'unpaid';
$current_method = $appt['payment_method'] ?? '';

if ($appt['a_status'] !== 'pending') {
    json_error('Only pending appointments can change payment method.');
}

if ($payment_status === 'paid') {
    json_error('This appointment is already paid.');
}

if ($current_method === $target_method) {
    json_error('This appointment is already set to that payment method.');
}

if ($current_method !== 'online') {
    json_error('Only online bookings can be switched here.');
}

try {
    db()->beginTransaction();

    db()->prepare(
        'UPDATE appointments
         SET payment_method = ?
         WHERE id = ?'
    )->execute([$target_method, $appt_id]);

    if (!empty($appt['payment_id'])) {
        db()->prepare(
            'UPDATE payments
             SET method = ?, xendit_link_id = NULL
             WHERE id = ?'
        )->execute([$target_method, $appt['payment_id']]);
    }

    db()->commit();
    json_success('Payment method changed to cash on clinic.');
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }

    if (IS_LOCAL) {
        error_log('Change payment method error: ' . $e->getMessage());
    }

    json_error('Unable to change payment method right now.', 500);
}

