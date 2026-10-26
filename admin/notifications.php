<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_admin();

$user_id = current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (isset($_POST['mark_all_read'])) {
        db()->prepare(
            'UPDATE notifications
             SET is_read = 1
             WHERE user_id = ?'
        )->execute([$user_id]);

        redirect(BASE_URL . '/admin/notifications.php');
    }

    $notification_id = $_POST['notification_id'] ?? '';
    if (ctype_digit($notification_id)) {
        db()->prepare(
            'UPDATE notifications
             SET is_read = 1
             WHERE id = ? AND user_id = ?'
        )->execute([$notification_id, $user_id]);

        $is_ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
        if ($is_ajax) {
            $stmt = db()->prepare(
                'SELECT title, message, created_at
                 FROM notifications
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([$notification_id, $user_id]);
            $notification = $stmt->fetch();

            header('Content-Type: application/json');
            if ($notification) {
                echo json_encode([
                    'success' => true,
                    'title' => $notification['title'],
                    'message' => $notification['message'],
                    'time' => date('M d, Y g:i A', strtotime($notification['created_at'])),
                ]);
            } else {
                echo json_encode(['success' => false]);
            }
            exit;
        }

        redirect(BASE_URL . '/admin/notifications.php');
    }
}

$stmt = db()->prepare(
    'SELECT id, type, title, message, created_at, is_read
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC'
);
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$unread_count = count(array_filter($notifications, fn($notification) => !$notification['is_read']));

$page_title = 'Notifications';
$active_page = 'notifications';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/admin-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <span class="topbar-title"><i class="bi bi-bell"></i> Notifications</span>
    </div>
    <div class="top-right">
        <a href="<?= BASE_URL ?>/admin/notifications.php" class="topbar-notif <?= $active === 'notifications' ? 'active' : '' ?>" style="margin:0; display:flex; flex-direction: row; justify-content: flex-start;">
            <i class="bi bi-bell-fill" style="font-size:25px;"></i>
            <?php if ($unread_notifications > 0): ?>
            <span id="sidebarNotifBadge" class="sidebar-notif-badge" data-count="<?= $unread_notifications ?>" style="margin:0; align-self:flex-start;"></span>
            <?php endif; ?>
        </a>
        <div class="topbar-right">
            <?php require ROOT_PATH . '/assets/partials/admin-account-dropdown.php'; ?>
        </div>
    </div>
</div>

<div class="page-content">
    <div class="page-header">
        <div class="d-flex justify-content-end align-items-center">
            <?php if ($unread_count > 0): ?>
            <form method="POST" style="display:inline;">
                <?= csrf_input() ?>
                <button type="submit" name="mark_all_read" class="read-btn btn-secondary btn-sm">
                    Mark all as read
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="notifications-container">
        <?php if (empty($notifications)): ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="bi bi-inbox"></i></div>
            <h3>No notifications yet</h3>
            <p>You'll see notifications here when you have updates about appointments and clinic activities.</p>
        </div>
        <?php else: ?>
        <div class="notifications-list">
            <?php foreach ($notifications as $notification): ?>
            <?php
            $respond_url = '';
            if ($notification['type'] === 'cancel_request' && preg_match('/Appointment ID:\s*(\d+)/i', $notification['message'], $matches)) {
                $respond_url = BASE_URL . '/admin/appointment-detail.php?id=' . (int) $matches[1];
            } elseif ($notification['type'] === 'cancel_request') {
                $respond_url = BASE_URL . '/admin/appointments.php?filter=cancel_requested';
            }
            ?>
            <form method="POST" style="margin:0;">
                <?= csrf_input() ?>
                <input type="hidden" name="notification_id" value="<?= $notification['id'] ?>">
                <button
                    type="submit"
                    class="notification-card <?= !$notification['is_read'] ? 'unread' : '' ?>"
                    data-id="<?= $notification['id'] ?>"
                >
                    <div class="notification-left">
                        <div class="notification-dot <?= !$notification['is_read'] ? 'unread-dot' : '' ?>"></div>
                    </div>
                    <div class="notification-content">
                        <div class="notification-title"><?= e($notification['title']) ?></div>
                        <div class="notification-message"><?= e($notification['message']) ?></div>
                        <div class="notification-time">
                            <?= date('M d, Y g:i A', strtotime($notification['created_at'])) ?>
                        </div>
                        <?php if ($respond_url): ?>
                        <div style="margin-top:10px;">
                            <a href="<?= e($respond_url) ?>" class="btn-white btn-sm" onclick="event.stopPropagation();">
                                Respond to Request
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </button>
            </form>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<div id="notificationModal" class="notification-modal" aria-hidden="true">
    <div class="notification-modal-content">
        <div class="notification-modal-header">
            <h3 id="modalTitle"></h3>
            <button class="notification-modal-close" onclick="closeNotificationModal()">&times;</button>
        </div>
        <div class="notification-modal-body">
            <div class="notification-detail">
                <div class="notification-detail-message" id="modalMessage"></div>
                <div class="notification-detail-time" id="modalTime"></div>
            </div>
        </div>
        <div class="notification-modal-footer"></div>
    </div>
</div>

<style>
.notifications-container { max-width:100%; }
.notifications-list { display:flex; flex-direction:column; gap:12px; }
.notification-card { display:flex; gap:16px; padding:16px; border:1px solid #e0e0e0; border-radius:8px; background:#fff; cursor:pointer; transition:all 0.2s ease; width:100%; text-align:left; }
.notification-card:hover { background:#f9f9f9; }
.notification-card.unread { background:#f0f8ff; border-color:#b3d9ff; }
.notification-left { display:flex; align-items:flex-start; padding-top:2px; }
.notification-dot { width:8px; height:8px; border-radius:50%; background:transparent; margin-right:8px; }
.notification-dot.unread-dot { background:#0066cc; }
.notification-content { flex:1; min-width:0; }
.notification-title { font-weight:600; color:#333; margin-bottom:4px; }
.notification-message { color:#666; font-size:14px; line-height:1.5; margin-bottom:8px; word-wrap: break-word; }
.notification-time { font-size:12px; color:#999; }
.read-btn { border:none; background:none; color:blue; cursor:pointer; margin-left:auto; }
.notification-modal { position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); display:none; align-items:center; justify-content:center; z-index:1300; }
.notification-modal.is-open { display:flex; }
.notification-modal-content { background:#fff; border-radius:12px; max-width:500px; width:90%; max-height:80vh; overflow:hidden; display:flex; flex-direction:column; }
.notification-modal-header { padding:20px 24px; border-bottom:1px solid #e0e0e0; display:flex; justify-content:space-between; align-items:center; }
.notification-modal-close { background:none; border:none; font-size:24px; color:#999; cursor:pointer; }
.notification-modal-close:hover { color:#666; }
.notification-modal-body { padding:24px; flex:1; overflow-y:auto; }
.notification-detail-message { color:#333; font-size:16px; line-height:1.6; margin-bottom:16px; word-wrap:break-word; }
.notification-detail-time { color:#999; font-size:14px; font-style:italic; }
</style>

<script>
function closeNotificationModal() {
    const modal = document.getElementById('notificationModal');
    if (modal) {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
    }
    document.body.style.overflow = '';
}

function openModalWithData(title, message, time) {
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalMessage').textContent = message;
    document.getElementById('modalTime').textContent = time;
    const modal = document.getElementById('notificationModal');
    if (modal) {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
    }
    document.body.style.overflow = 'hidden';
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.notifications-list form').forEach((form) => {
        form.addEventListener('submit', function (event) {
            event.preventDefault();

            const formData = new FormData(this);
            fetch(window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then((response) => response.json())
            .then((data) => {
                if (!data.success) {
                    return;
                }

                const card = this.querySelector('.notification-card');
                card.classList.remove('unread');
                card.querySelector('.notification-dot').classList.remove('unread-dot');

                const badge = document.getElementById('sidebarNotifBadge');
                if (badge) {
                    const currentCount = parseInt(badge.dataset.count, 10) || 0;
                    if (currentCount > 0) {
                        badge.dataset.count = currentCount - 1;
                        badge.textContent = currentCount - 1;
                        if (currentCount - 1 === 0) {
                            badge.style.display = 'none';
                        }
                    }
                }

                openModalWithData(data.title, data.message, data.time);
            })
            .catch((error) => console.error('Error:', error));
        });
    });

    const params = new URLSearchParams(window.location.search);
    const notifId = params.get('open_modal');
    if (!notifId) {
        return;
    }

    const card = document.querySelector(`[data-id="${notifId}"]`);
    if (!card) {
        return;
    }

    const title = card.querySelector('.notification-title').textContent;
    const message = card.querySelector('.notification-message').textContent;
    const time = card.querySelector('.notification-time').textContent;
    openModalWithData(title, message, time);
});
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
