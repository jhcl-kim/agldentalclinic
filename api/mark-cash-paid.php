<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$appointmentId = Sanitizer::int($_POST['appointment_id'] ?? 0);
$paymentId = Sanitizer::int($_POST['payment_id'] ?? 0);

if (!$appointmentId || !$paymentId) {
    json_error('Invalid request.');
}

$stmt = db()->prepare(
    'SELECT
        p.*,
        a.patient_id,
        a.a_status,
        s.name AS service_name,
        s.price,
        u.email,
        u.first_name,
        u.last_name
     FROM payments p
     JOIN appointments a ON a.id = p.appointment_id
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     WHERE p.id = ? AND p.appointment_id = ?'
);
$stmt->execute([$paymentId, $appointmentId]);
$payment = $stmt->fetch();

if (!$payment) {
    json_error('Payment not found.');
}

if ($payment['method'] !== 'cash') {
    json_error('Only cash payments can be manually marked as paid.');
}

if ($payment['p_status'] === 'paid') {
    json_error('This payment is already marked as paid.');
}

try {
    db()->beginTransaction();

    db()->prepare(
        'UPDATE payments
         SET p_status = "paid", paid_at = NOW(), marked_paid_by = ?
         WHERE id = ?'
    )->execute([current_user()['id'], $paymentId]);

    db()->prepare(
        'UPDATE appointments
         SET a_status = "confirmed"
         WHERE id = ? AND a_status = "pending"'
    )->execute([$appointmentId]);

    db()->commit();

    $patient = [
        'id' => $payment['patient_id'],
        'email' => $payment['email'],
        'first_name' => $payment['first_name'],
        'last_name' => $payment['last_name'],
    ];

    $appointmentStmt = db()->prepare(
        'SELECT appointment_date, start_time
         FROM appointments
         WHERE id = ?'
    );
    $appointmentStmt->execute([$appointmentId]);
    $appointment = $appointmentStmt->fetch();

    Notifier::cash_marked_paid($patient, $appointment, [
        'name' => $payment['service_name'],
        'price' => $payment['price'],
    ]);

    json_success('Payment confirmed and appointment is now confirmed.');
} catch (PDOException $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }

    if (IS_LOCAL) {
        error_log('Mark cash paid error: ' . $e->getMessage());
    }

    json_error('Something went wrong. Please try again.', 500);
}
