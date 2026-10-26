<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_patient();
Auth::require_complete_profile();

$stmt = db()->prepare(
    'SELECT id, 
    name, 
    category, 
    description, 
    price, 
    duration_minutes 
    FROM services 
    WHERE is_active = 1 
    ORDER BY category, name'
);
$stmt->execute();
$services = $stmt->fetchAll();

$services_by_category = [];
foreach ($services as $service) {
    $services_by_category[$service['category']][] = $service;
}

$category_icons = [
    'Preventive' => '🦷',
    'Restorative' => '🔧',
    'Cosmetic' => '✨',
    'Diagnostic' => '📋',
    'Pediatric' => '👶',
    'Endodontics' => '💉',
    'Oral Surgery' => '🩺',
    'Periodontics' => '🔬',
    'Prosthodontics' => '😁',
    'Orthodontics' => '📐',
    'Implants' => '🔩',
];

$page_title = 'Book Appointment';
$active_page = 'book';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/patient-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <span class="topbar-title">Book Appointment</span>
    </div>
    <div class="top-right">
        <a href="<?= BASE_URL ?>/patient/notifications.php" class="topbar-notif <?= $active === 'notifications' ? 'active' : '' ?>" style="margin:0; display:flex; flex-direction: row; justify-content: flex-start;">
            <i class="bi bi-bell-fill" style="font-size:25px;"></i>
            <?php if ($unread_notifications > 0): ?>
            <span id="sidebarNotifBadge" class="sidebar-notif-badge" data-count="<?= $unread_notifications ?>" style="margin:0; align-self:flex-start;"></span>
            <?php endif; ?>
        </a>
        <div class="topbar-right">
            <?php require ROOT_PATH . '/assets/partials/patient-account-dropdown.php'; ?>
        </div>
    </div>
</div>

<div class="page-body">
    <div class="d-flex align-items-center gap-2 mb-4" style="font-size:13px;">
        <span class="sk-badge badge-confirmed" style="padding:6px 14px;">1 · Select Service</span>
        <i class="bi bi-chevron-right" style="color:var(--muted);font-size:11px;"></i>
        <span class="sk-badge" style="background:var(--off);border:1.5px solid var(--n100);color:var(--muted);padding:6px 14px;">2 · Pick Date & Time</span>
        <i class="bi bi-chevron-right" style="color:var(--muted);font-size:11px;"></i>
        <span class="sk-badge" style="background:var(--off);border:1.5px solid var(--n100);color:var(--muted);padding:6px 14px;">3 · Payment</span>
    </div>

    <div class="sec-header">
        <span class="sec-header-title">Choose a Service</span>
    </div>
    <p style="font-size:13px;color:var(--muted);margin-bottom:24px;">
        Select the dental service you'd like to book. Scroll to browse all categories.
    </p>

    <?php foreach ($services_by_category as $category => $category_services): ?>
    <?php $category_icon = $category_icons[$category] ?? '🦷'; ?>
    <div class="mb-4">
        <div style="font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.09em;margin-bottom:12px;display:flex;align-items:center;gap:8px;">
            <?= $category_icon ?> <?= e($category) ?>
            <span style="flex:1;height:1px;background:var(--n100);display:inline-block;"></span>
        </div>
        <div class="row g-3">
            <?php foreach ($category_services as $service): ?>
            <div class="col-sm-6 col-md-4 col-lg-3">
                <div
                    class="sk-card service-select-card"
                    style="cursor:pointer;transition:all .2s;"
                    onclick="selectService(event, <?= $service['id'] ?>)"
                >
                    <div style="font-size:22px;margin-bottom:10px;"><?= $category_icon ?></div>
                    <div style="font-size:13px;font-weight:600;color:var(--n800);margin-bottom:5px;line-height:1.3;">
                        <?= e($service['name']) ?>
                    </div>
                    <?php if ($service['description']): ?>
                    <div style="font-size:11px;color:var(--muted);margin-bottom:10px;line-height:1.5;">
                        <?= e($service['description']) ?>
                    </div>
                    <?php endif; ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding-top:10px;border-top:1px solid var(--n100);">
                        <span style="font-family:var(--font-d);font-size:15px;font-weight:700;color:var(--n800);">
                            <?= $service['price'] > 0 ? format_peso($service['price']) : 'Ask us' ?>
                        </span>
                        <span style="font-size:10px;color:var(--muted);background:var(--n50);padding:2px 8px;border-radius:20px;border:1px solid var(--n100);">
                            <?= $service['duration_minutes'] ?>min
                        </span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<style>
.service-select-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 2px 0 rgba(255,255,255,.8) inset, var(--sh-md);
    border-color: var(--n200);
}

.service-select-card.selected {
    border-color: var(--n600);
    box-shadow: 0 2px 0 rgba(255,255,255,.8) inset, 0 0 0 3px rgba(42,82,152,.15);
}
</style>

<script>
function selectService(event, serviceId) {
    document.querySelectorAll('.service-select-card').forEach((card) => {
        card.classList.remove('selected');
    });

    event.currentTarget.classList.add('selected');

    setTimeout(() => {
        window.location.href = '<?= BASE_URL ?>/patient/book-schedule.php?service_id=' + serviceId;
    }, 200);
}
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>

