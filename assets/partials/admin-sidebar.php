<?php
// ============================================================
//  ADMIN SIDEBAR PARTIAL
//  Include after dashboard-head.php on every admin page.
//  Expects $active_page to be set before including.
// ============================================================
$u        = current_user();
$name     = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));
$initials = get_initials($u['first_name'] ?? '', $u['last_name'] ?? '');
$photo    = profile_photo_url($u['profile_photo'] ?? '');
$active   = $active_page ?? '';

// unread notification count for sidebar badge
$unread_notifications = 0;
if (!empty($u['id'])) {
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$u['id']]);
    $unread_notifications = (int) $stmt->fetchColumn();
}
?>
<div class="dash-wrap">
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon">
            <img src="<?= BASE_URL ?>/assets/img/logo.svg" alt="put clinic logo img here" onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'bi bi-hospital-fill\' style=\'color:#fff;font-size:16px;\'></i>'">
        </div>
        <div class="sidebar-logo-text">
            <div class="name">AGL Dental</div>
            <div class="role">Admin Panel</div>
        </div>
    </div>

    <div class="sidebar-user">
        <div class="sidebar-avatar">
            <?php if ($photo): ?>
            <img src="<?= e($photo) ?>" alt="<?= e($name) ?>">
            <?php else: ?>
            <?= e($initials) ?>
            <?php endif; ?>
        </div>
        <div>
            <div class="sidebar-user-name">Dr. <?= e($name ?: 'Admin') ?></div>
            <div class="sidebar-user-email"><?= e($u['email'] ?? '') ?></div>
        </div>
    </div>
    <nav class="sidebar-nav">
        <div class="sidebar-section-label" style="margin-top: 20px;">Overview</div>
        <a href="<?= BASE_URL ?>/admin/dashboard.php"
           class="sidebar-link <?= $active === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-grid-fill"></i> Dashboard
        </a>

        <div class="sidebar-section-label" style="margin-top:8px;">Appointments</div>
        <a href="<?= BASE_URL ?>/admin/appointments.php"
           class="sidebar-link <?= $active === 'appointments' ? 'active' : '' ?>">
            <i class="bi bi-calendar2-check-fill"></i> All Appointments
        </a>
        <a href="<?= BASE_URL ?>/admin/blocked-slots.php"
           class="sidebar-link <?= $active === 'blocked' ? 'active' : '' ?>">
            <i class="bi bi-calendar-x-fill"></i> Blocked Slots
        </a>

        <div class="sidebar-section-label" style="margin-top:8px;">Clinic</div>
        <a href="<?= BASE_URL ?>/admin/services.php"
           class="sidebar-link <?= $active === 'services' ? 'active' : '' ?>">
            <i class="bi bi-grid-3x3-gap-fill"></i> Services
        </a>
        <a href="<?= BASE_URL ?>/admin/patients.php"
           class="sidebar-link <?= $active === 'patients' ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i> Patients
        </a>
        <a href="<?= BASE_URL ?>/admin/payments.php"
           class="sidebar-link <?= $active === 'payments' ? 'active' : '' ?>">
            <i class="bi bi-cash-stack"></i> Payments
        </a>
    </nav>

</aside>
<div class="main-content">
