<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

csrf_verify();

$date = Sanitizer::date($_POST['blocked_date'] ?? '');
$blockType = Sanitizer::enum($_POST['block_type'] ?? '', ['whole', 'range']);
$startTime = Sanitizer::time($_POST['start_time'] ?? '');
$endTime = Sanitizer::time($_POST['end_time'] ?? '');
$reason = Sanitizer::text($_POST['reason'] ?? '');

if (!$date) {
    json_error('Please select a date.');
}

if (!$blockType) {
    json_error('Invalid block type.');
}

if (strtotime($date) < strtotime('today')) {
    json_error('Cannot block a date in the past.');
}

if ($blockType === 'range') {
    if (!$startTime || !$endTime) {
        json_error('Please select both start and end time.');
    }

    if ($startTime >= $endTime) {
        json_error('End time must be after start time.');
    }
}

try {
    db()->prepare(
        'INSERT INTO blocked_slots (blocked_date, start_time, end_time, reason, created_by)
         VALUES (?, ?, ?, ?, ?)'
    )->execute([
        $date,
        $blockType === 'range' ? $startTime : null,
        $blockType === 'range' ? $endTime : null,
        $reason ?: null,
        current_user()['id'],
    ]);

    json_success('Date blocked successfully.');
} catch (PDOException $e) {
    if (IS_LOCAL) {
        error_log('Save blocked slot error: ' . $e->getMessage());
    }

    json_error('Something went wrong. Please try again.', 500);
}
