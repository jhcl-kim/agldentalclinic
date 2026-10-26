<?php
// ============================================================
//  PATIENT SIDEBAR PARTIAL
//  Include after dashboard-head.php on every patient page.
//  Expects $active_page to be set before including.
// ============================================================
$u        = current_user();
$name     = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));
$initials = get_initials($u['first_name'] ?? '', $u['last_name'] ?? '');
$photo    = profile_photo_url($u['profile_photo'] ?? '');
$active   = $active_page ?? '';

// unread notification count for sidebar badge (safe query)
$unread_notifications = 0;
if (!empty($u['id'])) {
    try {
        $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$u['id']]);
        $unread_notifications = (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        // Table missing or DB error: badge shows 0
        if (IS_LOCAL) error_log('Sidebar badge query failed: ' . $e->getMessage());
    }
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
            <div class="role">Patient Portal</div>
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
            <div class="sidebar-user-name"><?= e($name ?: 'Patient') ?></div>
            <div class="sidebar-user-email"><?= e($u['email'] ?? '') ?></div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Menu</div>
        <a href="<?= BASE_URL ?>/patient/dashboard.php"
           class="sidebar-link <?= $active === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-house-fill"></i> Dashboard
        </a>
        <a href="<?= BASE_URL ?>/patient/book.php"
           class="sidebar-link <?= $active === 'book' ? 'active' : '' ?>">
            <i class="bi bi-calendar-plus-fill"></i> Book Appointment
        </a>
        <a href="<?= BASE_URL ?>/patient/appointments.php"
           class="sidebar-link <?= $active === 'appointments' ? 'active' : '' ?>">
            <i class="bi bi-calendar2-check-fill"></i> My Appointments
        </a>
        <a href="<?= BASE_URL ?>/patient/payment-history.php"
           class="sidebar-link <?= $active === 'payments' ? 'active' : '' ?>">
            <i class="bi bi-receipt"></i> Payments
        </a>
    </nav>

</aside>
<div class="main-content">