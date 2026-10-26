<?php
require_once __DIR__ . '/../config/app.php';
require_once ROOT_PATH . '/core/Auth.php';

Auth::require_login();

$userId = current_user()['id'];
$limit = (int) ($_GET['limit'] ?? 10);
$unreadOnly = filter_var($_GET['unread_only'] ?? false, FILTER_VALIDATE_BOOLEAN);

$countStmt = db()->prepare(
    'SELECT COUNT(*) AS unread_count
     FROM notifications
     WHERE user_id = ? AND is_read = 0'
);
$countStmt->execute([$userId]);
$unreadCount = $countStmt->fetchColumn();

$unreadFilter = $unreadOnly ? 'AND is_read = 0' : '';

$stmt = db()->prepare(
    "SELECT id, type, title, message, created_at, is_read
     FROM notifications
     WHERE user_id = ? {$unreadFilter}
     ORDER BY created_at DESC
     LIMIT ?"
);
$stmt->execute([$userId, $limit]);
$notifications = $stmt->fetchAll();

header('Content-Type: application/json');

echo json_encode([
    'success' => true,
    'notifications' => $notifications,
    'unread_count' => $unreadCount,
]);
