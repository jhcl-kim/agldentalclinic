<?php
// ============================================================
//  DENTIST DASHBOARD — Today's Appointments
//  Shows all appointments scheduled for today with
//  quick access to view details and add notes.
//  Cancel modal available for pending/confirmed appointments.
// ============================================================
require_once __DIR__ . '/../config/app.php';
Auth::require_dentist();
Auth::require_complete_profile();

$today = date('Y-m-d');

// Today's appointments
$stmt = db()->prepare(
    'SELECT a.id, a.appointment_date, a.start_time, a.end_time,
            a.a_status, a.payment_method, a.dentist_notes,
            s.name AS service_name, s.price, s.duration_minutes,
            u.first_name, u.last_name, u.profile_photo,
            u.blood_type, u.allergies, u.medical_conditions,
            p.p_status AS payment_status
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     WHERE a.appointment_date = ?
       AND a.a_status NOT IN ("cancelled")
     ORDER BY a.start_time ASC'
);
$stmt->execute([$today]);
$todays = $stmt->fetchAll();

// Quick stats
$stats = db()->prepare(
    'SELECT
        SUM(appointment_date = CURDATE() AND a_status NOT IN ("cancelled")) AS today_total,
        SUM(appointment_date = CURDATE() AND a_status = "completed")        AS today_done,
        SUM(appointment_date > CURDATE() AND a_status IN ("pending","confirmed")) AS upcoming
     FROM appointments'
);
$stats->execute();
$st = $stats->fetch();

$flash_success = get_flash('success');
$flash_error   = get_flash('error');
$page_title    = 'Today — ' . date('F j, Y');
$active_page   = 'dashboard';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/dentist-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <div>
            <span class="topbar-title">Today's Appointments</span>
        </div>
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

    <?php if ($flash_success): ?>
    <div class="alert alert-success" data-auto-dismiss>
        <i class="bi bi-check-circle-fill"></i> <?= e($flash_success) ?>
    </div>
    <?php endif; ?>
    <?php if ($flash_error): ?>
    <div class="alert alert-error" data-auto-dismiss>
        <i class="bi bi-exclamation-circle-fill"></i> <?= e($flash_error) ?>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Today Total</div>
                <div class="stat-val"><?= (int)$st['today_total'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Completed Today</div>
                <div class="stat-val"><?= (int)$st['today_done'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Remaining Today</div>
                <div class="stat-val"><?= max(0, (int)$st['today_total'] - (int)$st['today_done']) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Upcoming</div>
                <div class="stat-val"><?= (int)$st['upcoming'] ?></div>
                <div class="stat-sub">
                    <a href="<?= BASE_URL ?>/dentist/upcoming.php"
                       style="color:var(--n600);font-size:11px;">View all →</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Today's list -->
    <div class="sec-header">
        <span class="sec-header-title">Schedule for Today</span>
    </div>

    <?php if (empty($todays)): ?>
    <div class="empty-state sk-card">
        <i class="bi bi-calendar-check"></i>
        <p>No appointments scheduled for today.</p>
        <a href="<?= BASE_URL ?>/dentist/upcoming.php" class="btn-primary">
            View Upcoming
        </a>
    </div>
    <?php else: ?>

    <div class="row g-3">
        <?php foreach ($todays as $appt): ?>
        <div class="col-12">
            <div class="sk-card" style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;">

                <!-- Time column -->
                <div style="min-width:70px;text-align:center;flex-shrink:0;">
                    <div style="font-family:var(--font-d);font-size:18px;font-weight:700;
                                color:var(--n800);line-height:1;">
                        <?= date('g:i', strtotime($appt['start_time'])) ?>
                    </div>
                    <div style="font-size:10px;color:var(--muted);">
                        <?= date('A', strtotime($appt['start_time'])) ?>
                    </div>
                    <div style="font-size:10px;color:var(--muted);margin-top:2px;">
                        <?= $appt['duration_minutes'] ?>min
                    </div>
                </div>

                <!-- Divider -->
                <div style="width:1px;background:var(--n100);align-self:stretch;flex-shrink:0;"></div>

                <!-- Patient info -->
                <div style="flex:1;min-width:160px;">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                        <div class="avatar" style="width:36px;height:36px;font-size:12px;">
                            <?php if ($appt['profile_photo']): ?>
                            <img src="<?= profile_photo_url($appt['profile_photo']) ?>"
                                 style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">
                            <?php else: ?>
                            <?= get_initials($appt['first_name'], $appt['last_name']) ?>
                            <?php endif; ?>
                        </div>
                        <div>
                            <div style="font-size:14px;font-weight:600;color:var(--n800);">
                                <?= e($appt['first_name'] . ' ' . $appt['last_name']) ?>
                            </div>
                            <div style="font-size:11px;color:var(--muted);">
                                <?= e($appt['service_name']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Medical flags -->
                    <?php if ($appt['allergies'] || $appt['blood_type'] || $appt['medical_conditions']): ?>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;">
                        <?php if ($appt['blood_type']): ?>
                        <span style="font-size:10px;background:#EBF0FA;color:var(--n800);
                                     padding:2px 8px;border-radius:20px;border:1px solid var(--n100);">
                            🩸 <?= e($appt['blood_type']) ?>
                        </span>
                        <?php endif; ?>
                        <?php if ($appt['allergies']): ?>
                        <span style="font-size:10px;background:#FEF6E4;color:#8A5A10;
                                     padding:2px 8px;border-radius:20px;border:1px solid #E8C87A;"
                              title="<?= e($appt['allergies']) ?>">
                            ⚠️ Allergies
                        </span>
                        <?php endif; ?>
                        <?php if ($appt['medical_conditions']): ?>
                        <span style="font-size:10px;background:#fff5f5;color:var(--danger);
                                     padding:2px 8px;border-radius:20px;border:1px solid #fcc;"
                              title="<?= e($appt['medical_conditions']) ?>">
                            🏥 Medical condition
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Status & actions -->
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;flex-shrink:0;">
                    <?= status_badge($appt['a_status']) ?>
                    <?= status_badge($appt['payment_status'] ?? 'unpaid') ?>
                    <a href="<?= BASE_URL ?>/dentist/appointment-detail.php?id=<?= $appt['id'] ?>"
                       class="btn-primary btn-sm">
                        <i class="bi bi-pencil-fill"></i> Notes
                    </a>
                    <?php if (in_array($appt['a_status'], ['pending','confirmed'])): ?>
                    <button class="btn-danger btn-sm"
                            onclick="openCancelModal(
                                <?= $appt['id'] ?>,
                                '<?= e(addslashes($appt['service_name'])) ?>',
                                '<?= format_date($appt['appointment_date']) ?>'
                            )">
                        Cancel
                    </button>
                    <?php endif; ?>
                </div>

            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
