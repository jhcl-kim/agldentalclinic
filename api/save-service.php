<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$serviceId = Sanitizer::int($_POST['service_id'] ?? 0);
$price = Sanitizer::float($_POST['price'] ?? -1);
$durationMinutes = Sanitizer::int($_POST['duration_minutes'] ?? 0);
$isActive = Sanitizer::int($_POST['is_active'] ?? 1);

if (!$serviceId) {
    json_error('Invalid service.');
}

if ($price < 0) {
    json_error('Please enter a valid price.');
}

if ($durationMinutes < 5) {
    json_error('Duration must be at least 5 minutes.');
}

$stmt = db()->prepare('SELECT id FROM services WHERE id = ?');
$stmt->execute([$serviceId]);

if (!$stmt->fetch()) {
    json_error('Service not found.');
}

db()->prepare(
    'UPDATE services
     SET price = ?, duration_minutes = ?, is_active = ?
     WHERE id = ?'
)->execute([$price, $durationMinutes, $isActive, $serviceId]);

json_success('Service updated successfully.');
