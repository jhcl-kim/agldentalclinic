<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$appointmentId = Sanitizer::int($_POST['appointment_id'] ?? 0);
$reason = Sanitizer::textarea($_POST['reason'] ?? '');

if (!$appointmentId) {
    json_error('Invalid appointment.');
}

if (!$reason) {
    json_error('Cancellation reason is required.');
}

$user = current_user();
$userId = $user['id'];
$role = current_role();

$stmt = db()->prepare(
    'SELECT
        a.*,
        s.name AS service_name,
        s.price,
        u.id AS patient_id_col,
        u.email AS patient_email,
        u.first_name AS patient_first,
        u.last_name AS patient_last
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     WHERE a.id = ?'
);
$stmt->execute([$appointmentId]);
$appointment = $stmt->fetch();

if (!$appointment) {
    json_error('Appointment not found.');
}

if ($role === 'patient' && $appointment['patient_id'] !== $userId) {
    json_error('Access denied.', 403);
}

if ($role === 'dentist' && $appointment['a_status'] === 'completed') {
    json_error('Cannot cancel a completed appointment.');
}

if ($role === 'patient' && !in_array($appointment['a_status'], ['pending', 'confirmed'], true)) {
    json_error('You can only cancel pending or confirmed appointments.');
}

if ($appointment['a_status'] === 'cancelled') {
    json_error('Appointment is already cancelled.');
}

try {
    db()->beginTransaction();

    if ($role === 'patient' && $appointment['a_status'] === 'confirmed') {
        db()->prepare(
            'UPDATE appointments
             SET a_status = "cancel_requested", cancel_reason = ?
             WHERE id = ?'
        )->execute([$reason, $appointmentId]);
    } else {
        db()->prepare(
            'UPDATE appointments
             SET a_status = "cancelled", cancelled_by = ?, cancel_reason = ?, cancelled_at = NOW()
             WHERE id = ?'
        )->execute([$userId, $reason, $appointmentId]);
    }

    db()->commit();

    $patient = [
        'id' => $appointment['patient_id_col'],
        'email' => $appointment['patient_email'],
        'first_name' => $appointment['patient_first'],
        'last_name' => $appointment['patient_last'],
    ];

    $service = [
        'name' => $appointment['service_name'],
        'price' => $appointment['price'],
    ];

    if ($role === 'patient' && $appointment['a_status'] === 'confirmed') {
        Notifier::cancellation_requested($appointment, $patient, $service, $reason);
        json_success('Cancellation request sent to admin for approval.');
    }

    $cancelledBy = [
        'id' => $userId,
        'role' => $role,
        'first_name' => $user['first_name'],
        'last_name' => $user['last_name'],
    ];

    Notifier::booking_cancelled($appointment, $patient, $service, $cancelledBy, $reason);
    json_success('Appointment cancelled successfully.');
} catch (PDOException $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }

    if (IS_LOCAL) {
        error_log('Cancel error: ' . $e->getMessage());
    }

    json_error('Something went wrong. Please try again.', 500);
}
