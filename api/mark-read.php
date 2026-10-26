<?php
require_once __DIR__ . '/../config/app.php';
require_once ROOT_PATH . '/core/Auth.php';

header('Content-Type: application/json');

if (!Auth::is_logged_in()) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized',
    ]);
    exit;
}

$userId = current_user()['id'];

if (isset($_POST['all']) && $_POST['all'] == '1') {
    $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $stmt->execute([$userId]);
    $affected = $stmt->rowCount();

    echo json_encode([
        'success' => true,
        'message' => "Marked {$affected} notifications as read",
    ]);
    exit;
}

if (isset($_POST['id']) && ctype_digit($_POST['id'])) {
    $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
    $stmt->execute([$_POST['id'], $userId]);

    echo json_encode([
        'success' => $stmt->rowCount() > 0,
        'message' => $stmt->rowCount() > 0 ? 'Marked as read' : 'Not found',
    ]);
    exit;
}

echo json_encode([
    'success' => false,
    'message' => 'Invalid request',
]);
