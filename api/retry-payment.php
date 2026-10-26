<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_patient();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$appt_id = Sanitizer::int($_POST['appointment_id'] ?? 0);
$patient_id = current_user()['id'];

if (!$appt_id) {
    json_error('Invalid appointment.');
}

$stmt = db()->prepare(
    'SELECT a.id, a.patient_id, a.a_status, a.appointment_date, a.start_time, a.payment_method,
            s.name AS service_name, s.price,
            p.id AS payment_id, p.p_status AS payment_status, p.method AS pay_method
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     WHERE a.id = ? AND a.patient_id = ?'
);
$stmt->execute([$appt_id, $patient_id]);
$appt = $stmt->fetch();

if (!$appt) {
    json_error('Appointment not found.', 404);
}

$payment_method = $appt['pay_method'] ?? $appt['payment_method'];
$payment_status = $appt['payment_status'] ?? 'unpaid';

if ($payment_method !== 'online') {
    json_error('This appointment is not set for online payment.');
}

if ($payment_status === 'paid') {
    json_error('This appointment is already paid.');
}

if ($appt['a_status'] !== 'pending') {
    json_error('Payment retry is only allowed for pending appointments.');
}

try {
    $amount = (int) round((float) $appt['price']);
    $description = 'AGL Dental - ' . $appt['service_name'] . ' on ' . format_date($appt['appointment_date']);
    $link = xendit_create_link($amount, $description, $appt_id);

    if (empty($link['url']) || empty($link['link_id'])) {
        throw new RuntimeException('Xendit did not return a valid payment link.');
    }

    db()->prepare(
        'UPDATE payments
         SET xendit_link_id = ?
         WHERE id = ?'
    )->execute([$link['link_id'], $appt['payment_id']]);

    json_success('Payment link created.', ['url' => $link['url']]);
} catch (Throwable $e) {
    if (IS_LOCAL) {
        error_log('Retry payment error: ' . $e->getMessage());
    }

    json_error('Unable to create a new Xendit payment link: ' . $e->getMessage(), 500);
}

