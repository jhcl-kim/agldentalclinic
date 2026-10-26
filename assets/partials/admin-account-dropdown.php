<?php
$u = current_user() ?? [];
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
?>
<div class="topbar-account"  id="adminAccountMenu">
    <button type="button" class="topbar-account-btn" onclick="toggleAdminAccountMenu()" aria-haspopup="true" aria-expanded="false">
        <span class="topbar-avatar topbar-avatar-btn">
            <?php if (!empty($u['profile_photo'])): ?>
            <img src="<?= profile_photo_url($u['profile_photo']) ?>" alt="<?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))) ?>">
            <?php else: ?>
            <?= e(get_initials($u['first_name'] ?? '', $u['last_name'] ?? '')) ?>
            <?php endif; ?>
        </span>
        <i class="bi bi-chevron-down topbar-account-caret"></i>
    </button>

    <div class="topbar-account-menu" id="adminAccountDropdown" role="menu" aria-label="Admin account menu">
        <a href="<?= BASE_URL ?>/admin/profile.php"
           class="topbar-account-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>"
           role="menuitem">
            <i class="bi bi-person-fill"></i>
            <span>Profile</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/settings.php"
           class="topbar-account-link <?= $currentPage === 'settings.php' ? 'active' : '' ?>"
           role="menuitem">
            <i class="bi bi-gear-fill"></i>
            <span>Settings</span>
        </a>
        <a href="<?= BASE_URL ?>/admin/faqs.php"
           class="topbar-account-link <?= $currentPage === 'faqs.php' ? 'active' : '' ?>"
           role="menuitem">
            <i class="bi bi-question-circle-fill"></i>
            <span>FAQs</span>
        </a>
        <div class="topbar-account-divider"></div>
        <a href="<?= BASE_URL ?>/auth/logout.php"
           class="topbar-account-link topbar-account-link-danger"
           role="menuitem">
            <i class="bi bi-box-arrow-right"></i>
            <span>Log out</span>
        </a>
    </div>
</div>
