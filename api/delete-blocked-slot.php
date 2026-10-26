<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$slotId = Sanitizer::int($_POST['slot_id'] ?? 0);
if (!$slotId) {
    json_error('Invalid slot.');
}

$stmt = db()->prepare('SELECT id FROM blocked_slots WHERE id = ?');
$stmt->execute([$slotId]);

if (!$stmt->fetch()) {
    json_error('Blocked slot not found.');
}

db()->prepare('DELETE FROM blocked_slots WHERE id = ?')->execute([$slotId]);

json_success('Blocked slot removed.');
