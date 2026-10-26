<?php
// ============================================================
//  DENTIST — Upcoming Appointments
//  All confirmed/pending appointments from tomorrow onwards.
//  Cancel modal available for each appointment.
// ============================================================
require_once __DIR__ . '/../config/app.php';
Auth::require_dentist();
Auth::require_complete_profile();

$stmt = db()->prepare(
    'SELECT a.id, a.appointment_date, a.start_time, a.end_time,
            a.a_status, a.payment_method,
            s.name AS service_name, s.duration_minutes,
            u.first_name, u.last_name, u.profile_photo,
            u.blood_type, u.allergies,
            p.p_status AS payment_status
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     WHERE a.appointment_date > CURDATE()
       AND (
         (a.a_status = "confirmed")
         OR (a.a_status = "pending" AND a.payment_method = "cash")
       )
     ORDER BY a.appointment_date ASC, a.start_time ASC'
);
$stmt->execute();
$appointments = $stmt->fetchAll();

// Group by date
$grouped = [];
foreach ($appointments as $appt) {
    $grouped[$appt['appointment_date']][] = $appt;
}

$page_title  = 'Upcoming Appointments';
$active_page = 'upcoming';
require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/dentist-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <span class="topbar-title">Upcoming Appointments</span>
    </div>
    <div class="top-right">
        <a href="<?= BASE_URL ?>/dentist/notifications.php" class="topbar-notif <?= $active === 'notifications' ? 'active' : '' ?>" style="margin:0; display:flex; flex-direction: row; justify-content: flex-start;">
            <i class="bi bi-bell-fill" style="font-size:25px;"></i>
            <?php if ($unread_notifications > 0): ?>
            <span id="sidebarNotifBadge" class="sidebar-notif-badge" data-count="<?= $unread_notifications ?>" style="margin:0; align-self:flex-start;"></span>
            <?php endif; ?>
        </a>
        <div class="topbar-right">
            <?php require ROOT_PATH . '/assets/partials/dentist-account-dropdown.php'; ?>
        </div>
    </div>
</div>

<div class="page-body">

    <?php if (empty($appointments)): ?>
    <div class="empty-state sk-card">
        <i class="bi bi-calendar-week"></i>
        <p>No upcoming appointments.</p>
    </div>
    <?php else: ?>

    <?php foreach ($grouped as $date => $appts): ?>
    <div class="mb-4">
        <!-- Date header -->
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
            <div class="appt-date-box" style="min-width:52px;padding:6px 10px;">
                <div class="day"><?= date('d', strtotime($date)) ?></div>
                <div class="mon"><?= date('M', strtotime($date)) ?></div>
            </div>
            <div>
                <div style="font-size:14px;font-weight:600;color:var(--n800);">
                    <?= date('l', strtotime($date)) ?>
                </div>
                <div style="font-size:11px;color:var(--muted);">
                    <?= count($appts) ?> appointment<?= count($appts) > 1 ? 's' : '' ?>
                </div>
            </div>
        </div>

        <?php foreach ($appts as $appt): ?>
        <div class="appt-item" style="flex-wrap:wrap;margin-left:62px;">
            <div style="text-align:center;min-width:56px;flex-shrink:0;">
                <div style="font-size:14px;font-weight:600;color:var(--n800);">
                    <?= format_time($appt['start_time']) ?>
                </div>
                <div style="font-size:10px;color:var(--muted);"><?= $appt['duration_minutes'] ?>min</div>
            </div>

            <div class="appt-info" style="min-width:140px;">
                <div class="appt-name">
                    <?= e($appt['first_name'] . ' ' . $appt['last_name']) ?>
                </div>
                <div class="appt-meta">
                    <?= e($appt['service_name']) ?>
                    &nbsp;·&nbsp;
                    <?= $appt['payment_method'] === 'online' ? 'Online' : 'Cash' ?>
                </div>
                <?php if ($appt['allergies']): ?>
                <div style="font-size:10px;color:#8A5A10;margin-top:3px;">
                    ⚠️ <?= e(truncate($appt['allergies'], 50)) ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="d-flex align-items-center gap-2 flex-wrap ms-auto">
                <?= status_badge($appt['a_status']) ?>
                <?= status_badge($appt['payment_status'] ?? 'unpaid') ?>
                <a href="<?= BASE_URL ?>/dentist/appointment-detail.php?id=<?= $appt['id'] ?>"
                   class="btn-white btn-sm">
                    <i class="bi bi-eye"></i> View
                </a>
                <button class="btn-danger btn-sm"
                        onclick="openCancelModal(
                            <?= $appt['id'] ?>,
                            '<?= e(addslashes($appt['service_name'])) ?>',
                            '<?= format_date($appt['appointment_date']) ?>'
                        )">
                    Cancel
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>
</div>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
