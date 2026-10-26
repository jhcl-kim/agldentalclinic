<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();
Auth::require_complete_profile();

$stats = db()->query(
    'SELECT
        (SELECT COUNT(*) FROM users WHERE role = "patient") AS total_patients,
        (SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE() AND a_status NOT IN ("cancelled")) AS today_appts,
        (SELECT COUNT(*) FROM appointments WHERE a_status = "pending") AS pending_appts,
        (SELECT COUNT(*) FROM appointments WHERE a_status = "confirmed") AS confirmed_appts,
        (SELECT COUNT(*) FROM appointments WHERE a_status = "completed") AS completed_appts,
        (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE p_status = "paid") AS total_revenue,
        (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE p_status = "paid" AND paid_at >= DATE_FORMAT(CURDATE(), "%Y-%m-01") AND paid_at < DATE_ADD(DATE_FORMAT(CURDATE(), "%Y-%m-01"), INTERVAL 1 MONTH)) AS month_revenue,
        (SELECT COUNT(*) FROM payments WHERE p_status = "unpaid") AS pending_cash,
        (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE p_status = "unpaid") AS pending_unpaid_amount'
)->fetch();

$recentAppointments = db()->query(
    'SELECT
        a.id,
        a.appointment_date,
        a.start_time,
        a.a_status,
        a.payment_method,
        s.name AS service_name,
        u.first_name,
        u.last_name,
        p.p_status AS payment_status
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     ORDER BY a.created_at DESC
     LIMIT 8'
)->fetchAll();

$announcement = get_setting('announcement_banner', '');
$announcementActive = get_setting('announcement_active', '0');

$statusCards = [
    ['label' => 'Pending', 'count' => (int) $stats['pending_appts'], 'link' => BASE_URL . '/admin/appointments.php?filter=pending'],
    ['label' => 'Confirmed', 'count' => (int) $stats['confirmed_appts'], 'link' => BASE_URL . '/admin/appointments.php?filter=confirmed'],
    ['label' => 'Completed', 'count' => (int) $stats['completed_appts'], 'link' => BASE_URL . '/admin/appointments.php?filter=completed'],
];

$quickActions = [
    [
        'href' => BASE_URL . '/admin/payments.php?filter=unpaid',
        'title' => 'Mark Cash Paid',
        'subtitle' => (int) $stats['pending_cash'] . ' pending',
        'icon' => 'bi bi-cash-coin',
        'bg' => 'linear-gradient(135deg,#2e7d32,#1b5e20)',
    ],
    [
        'href' => BASE_URL . '/admin/blocked-slots.php',
        'title' => 'Block a Date',
        'subtitle' => 'Holidays, day-offs',
        'icon' => 'bi bi-calendar-x-fill',
        'bg' => 'linear-gradient(135deg,var(--n600),var(--n800))',
    ],
    [
        'href' => BASE_URL . '/admin/settings.php',
        'title' => 'Announcement',
        'subtitle' => $announcementActive === '1' ? 'Currently active' : 'Currently off',
        'icon' => 'bi bi-megaphone-fill',
        'bg' => 'linear-gradient(135deg,var(--gold),#A87B28)',
    ],
    [
        'href' => BASE_URL . '/admin/services.php',
        'title' => 'Edit Services',
        'subtitle' => 'Prices and durations',
        'icon' => 'bi bi-grid-3x3-gap-fill',
        'bg' => 'linear-gradient(135deg,#7b1fa2,#4a148c)',
    ],
];

$flashSuccess = get_flash('success');
$page_title = 'Dashboard';
$active_page = 'dashboard';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/admin-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <span class="topbar-title">Dashboard</span>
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

<div class="page-body"  style="overflow: hidden;">
    <?php if ($flashSuccess): ?>
    <div class="alert alert-success" data-auto-dismiss>
        <i class="bi bi-check-circle-fill"></i>
        <?= e($flashSuccess) ?>
    </div>
    <?php endif; ?>

    <?php if ($announcementActive === '1' && $announcement): ?>
    <div class="alert alert-info mb-4">
        <i class="bi bi-megaphone-fill"></i>
        <div style="flex:1;">
            <strong>Active Announcement:</strong>
            <?= e($announcement) ?>
        </div>
        <a href="<?= BASE_URL ?>/admin/settings.php" class="btn-white btn-sm ms-2">Edit</a>
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="sk-card-navy stat-card" style="background:linear-gradient(160deg,var(--n600),var(--n800));border:1.5px solid var(--n900);">
                <div class="stat-label" style="color:rgba(255,255,255,.6);">Total Patients</div>
                <div class="stat-val" style="color:#fff;"><?= number_format($stats['total_patients']) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Today's Appts</div>
                <div class="stat-val"><?= (int) $stats['today_appts'] ?></div>
                <div class="stat-sub">
                    <a href="<?= BASE_URL ?>/admin/appointments.php?filter=today" style="color:var(--n600);font-size:11px;">View -></a>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Pending Cash</div>
                <div class="stat-val"><?= (int) $stats['pending_cash'] ?></div>
                <div class="stat-sub" style="color:var(--gold);"><?= format_peso((float) $stats['pending_unpaid_amount']) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Month Revenue</div>
                <div class="stat-val" style="font-size:20px;"><?= format_peso($stats['month_revenue']) ?></div>
                <div class="stat-sub">Total: <?= format_peso($stats['total_revenue']) ?></div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ($statusCards as $card): ?>
        <div class="col-4">
            <a href="<?= $card['link'] ?>" style="text-decoration:none;">
                <div class="stat-card" style="text-align:center;">
                    <div class="stat-val"><?= $card['count'] ?></div>
                    <div style="margin-top:6px;"><?= status_badge(strtolower($card['label'])) ?></div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-lg-8 recent-appointments-col">
            <div class="sec-header">
                <span class="sec-header-title">Recent Appointments</span>
                <a href="<?= BASE_URL ?>/admin/appointments.php" class="btn-white btn-sm">
                    View All <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <?php if (empty($recentAppointments)): ?>
            <div class="empty-state sk-card">
                <i class="bi bi-calendar-x"></i>
                <p>No appointments yet.</p>
            </div>
            <?php else: ?>
            <div class="table-wrap" style="height: 400px; ">
                <table>
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Service</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAppointments as $appointment): ?>
                        <tr>
                            <td style="font-weight:500;"><?= e($appointment['first_name'] . ' ' . $appointment['last_name']) ?></td>
                            <td style="color:var(--muted);"><?= e($appointment['service_name']) ?></td>
                            <td style="color:var(--muted);"><?= format_date($appointment['appointment_date']) ?></td>
                            <td><?= status_badge($appointment['a_status']) ?></td>
                            <td><?= status_badge($appointment['payment_status'] ?? 'unpaid') ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/appointment-detail.php?id=<?= $appointment['id'] ?>" class="btn-white btn-sm">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <div class="sec-header">
                <span class="sec-header-title">Quick Actions</span>
            </div>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <?php foreach ($quickActions as $action): ?>
                <a
                    href="<?= $action['href'] ?>"
                    class="sk-card"
                    style="text-decoration:none;display:flex;align-items:center;gap:12px;transition:all .2s;"
                    onmouseover="this.style.transform='translateY(-2px)'"
                    onmouseout="this.style.transform=''"
                >
                    <div style="width:38px;height:38px;border-radius:10px;flex-shrink:0;background:<?= $action['bg'] ?>;display:flex;align-items:center;justify-content:center;">
                        <i class="<?= $action['icon'] ?>" style="color:#fff;font-size:16px;"></i>
                    </div>
                    <div>
                        <div style="font-size:13px;font-weight:600;color:var(--n800);"><?= e($action['title']) ?></div>
                        <div style="font-size:11px;color:var(--muted);"><?= e($action['subtitle']) ?></div>
                    </div>
                    <i class="bi bi-chevron-right ms-auto" style="color:var(--muted);"></i>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
