<?php
// ============================================================
//  DENTIST SIDEBAR PARTIAL
//  Include after dashboard-head.php on every dentist page.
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
<!-- ── Sidebar ── -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon">
            <img src="<?= BASE_URL ?>/assets/img/logo.svg" alt="put clinic logo img here" onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'bi bi-hospital-fill\' style=\'color:#fff;font-size:16px;\'></i>'">
        </div>
        <div class="sidebar-logo-text">
            <div class="name">AGL Dental</div>
            <div class="role">Dentist Portal</div>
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
            <div class="sidebar-user-name">Dr. <?= e($name ?: 'Dentist') ?></div>
            <div class="sidebar-user-email"><?= e($u['email'] ?? '') ?></div>
        </div>
    </div>

    <nav class="sidebar-nav" style="margin-top: 20px;">
        <div class="sidebar-section-label">Appointments</div>
        <a href="<?= BASE_URL ?>/dentist/dashboard.php"
           class="sidebar-link <?= $active === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-calendar-day-fill"></i> Today
        </a>
        <a href="<?= BASE_URL ?>/dentist/upcoming.php"
           class="sidebar-link <?= $active === 'upcoming' ? 'active' : '' ?>">
            <i class="bi bi-calendar-week-fill"></i> Upcoming
        </a>
        <a href="<?= BASE_URL ?>/dentist/previous.php"
           class="sidebar-link <?= $active === 'previous' ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i> Previous
        </a>

    </nav>

    <div class="sidebar-footer" style="padding-top:10px;padding-bottom:28px; height: 300px; font-size: 16px;">
        <div style="border:1px solid rgba(255,255,255,.10);border-radius:12px;padding:10px 12px;background:rgba(255,255,255,.04); font-size: 16px;">
            <div id="dentistSidebarTime" style="font-family:var(--font-d);font-size:16px;color:#fff;line-height:1.1; font-size: 16px;">
                --:--:--
            </div>
            <div id="dentistSidebarDate" style="font-size:11px;color:rgba(255,255,255,.55);margin-top:2px; font-size: 16px;">
                ---
            </div>
        </div>
    </div>
</aside>

<!-- ── Main ── -->
<div class="main-content">
<script>
(function () {
    const timeEl = document.getElementById('dentistSidebarTime');
    const dateEl = document.getElementById('dentistSidebarDate');
    if (!timeEl || !dateEl) return;

    function renderSidebarClock() {
        const now = new Date();
        timeEl.textContent = now.toLocaleTimeString([], {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        dateEl.textContent = now.toLocaleDateString([], {
            weekday: 'short',
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
    }

    renderSidebarClock();
    setInterval(renderSidebarClock, 1000);
})();
</script>
