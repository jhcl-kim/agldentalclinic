<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$patientId = Sanitizer::int($_POST['patient_id'] ?? 0);
$isActive = Sanitizer::int($_POST['is_active'] ?? -1);

if (!$patientId || !in_array($isActive, [0, 1], true)) {
    json_error('Invalid request.');
}

$stmt = db()->prepare(
    'SELECT id, role
     FROM users
     WHERE id = ? AND role = "patient"'
);
$stmt->execute([$patientId]);

if (!$stmt->fetch()) {
    json_error('Patient not found.');
}

db()->prepare(
    'UPDATE users
     SET is_active = ?
     WHERE id = ?'
)->execute([$isActive, $patientId]);

json_success($isActive ? 'Account activated.' : 'Account deactivated.');
