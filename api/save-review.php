<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_patient();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$appointmentId = Sanitizer::int($_POST['appointment_id'] ?? 0);
$rating = Sanitizer::int($_POST['rating'] ?? 0);
$comment = Sanitizer::textarea($_POST['comment'] ?? '');

if (!$appointmentId) {
    json_error('Invalid appointment.');
}

if ($rating < 1 || $rating > 5) {
    json_error('Rating must be between 1 and 5.');
}

$userId = current_user()['id'];

$stmt = db()->prepare(
    'SELECT id
     FROM appointments
     WHERE id = ? AND patient_id = ? AND a_status = "completed"'
);
$stmt->execute([$appointmentId, $userId]);

if (!$stmt->fetch()) {
    json_error('Appointment not found or not yet completed.');
}

$stmt = db()->prepare('SELECT id FROM reviews WHERE appointment_id = ?');
$stmt->execute([$appointmentId]);

if ($stmt->fetch()) {
    json_error('You have already reviewed this appointment.');
}

try {
    db()->prepare(
        'INSERT INTO reviews (appointment_id, patient_id, rating, r_comment)
         VALUES (?, ?, ?, ?)'
    )->execute([$appointmentId, $userId, $rating, $comment ?: null]);

    json_success('Review submitted. Thank you!');
} catch (PDOException $e) {
    if (IS_LOCAL) {
        error_log('Review error: ' . $e->getMessage());
    }

    json_error('Something went wrong. Please try again.', 500);
}
