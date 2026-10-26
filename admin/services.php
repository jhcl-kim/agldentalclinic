<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

$search = Sanitizer::text($_GET['search'] ?? '');
$categoryFilter = Sanitizer::text($_GET['category'] ?? 'all');
$statusFilter = Sanitizer::enum($_GET['status'] ?? 'all', ['all', 'active', 'hidden']);
$sort = Sanitizer::enum($_GET['sort'] ?? 'category_asc', [
    'category_asc',
    'category_desc',
    'name_asc',
    'name_desc',
    'duration_asc',
    'duration_desc',
    'status_asc',
    'status_desc',
]);

if ($search !== '') {
    $categoryFilter = 'all';
    $statusFilter = 'all';
    $sort = 'category_asc';
}

$categories = db()->query(
    'SELECT DISTINCT category
     FROM services
     WHERE category IS NOT NULL AND category <> ""
     ORDER BY category ASC'
)->fetchAll(PDO::FETCH_COLUMN);

$searchRows = db()->query(
    'SELECT DISTINCT name, category, duration_minutes
     FROM services
     ORDER BY name ASC'
)->fetchAll();

$searchSuggestions = [];
foreach ($searchRows as $row) {
    $searchSuggestions[] = $row['name'];
    if (!empty($row['category'])) {
        $searchSuggestions[] = $row['category'];
    }
    $searchSuggestions[] = (string) (int) $row['duration_minutes'];
    $searchSuggestions[] = (int) $row['duration_minutes'] . ' min';
}
$searchSuggestions = array_values(array_unique(array_filter($searchSuggestions)));

$where = ['1=1'];
$params = [];

if ($search) {
    $where[] = '(
        LOWER(name) LIKE LOWER(?)
        OR LOWER(category) LIKE LOWER(?)
        OR CAST(duration_minutes AS CHAR) LIKE ?
        OR CONCAT(duration_minutes, " min") LIKE ?
    )';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($categoryFilter !== 'all') {
    $where[] = 'category = ?';
    $params[] = $categoryFilter;
}

if ($statusFilter !== 'all') {
    $where[] = 'is_active = ?';
    $params[] = $statusFilter === 'active' ? 1 : 0;
}

$sortMap = [
    'category_asc' => ['category', 'ASC'],
    'category_desc' => ['category', 'DESC'],
    'name_asc' => ['name', 'ASC'],
    'name_desc' => ['name', 'DESC'],
    'duration_asc' => ['duration_minutes', 'ASC'],
    'duration_desc' => ['duration_minutes', 'DESC'],
    'status_asc' => ['is_active', 'ASC'],
    'status_desc' => ['is_active', 'DESC'],
];
[$orderBy, $orderDir] = $sortMap[$sort] ?? ['category', 'ASC'];

$srvcTitle = 'Services';
if ($search !== '') {
    $srvcTitle = 'Search: ' . $search;
} elseif ($categoryFilter !== 'all') {
    $srvcTitle = 'Category: ' . $categoryFilter;
} elseif ($statusFilter !== 'all') {
    $srvcTitle = 'Status: ' . ucfirst($statusFilter);
} elseif ($sort !== 'category_asc') {
    $sortLabels = [
        'category_asc' => 'Category A-Z',
        'category_desc' => 'Category Z-A',
        'name_asc' => 'Service Name A-Z',
        'name_desc' => 'Service Name Z-A',
        'duration_asc' => 'Duration Low to High',
        'duration_desc' => 'Duration High to Low',
        'status_asc' => 'Status Active First',
        'status_desc' => 'Status Hidden First',
    ];
    $srvcTitle = 'Sort: ' . ($sortLabels[$sort] ?? 'Services');
}

$stmt = db()->prepare(
    'SELECT id, name, category, price, duration_minutes, is_active
     FROM services
     WHERE ' . implode(' AND ', $where) . "
     ORDER BY {$orderBy} {$orderDir}, name ASC"
);
$stmt->execute($params);
$services = $stmt->fetchAll();

$flashSuccess = get_flash('success');
$page_title = 'Services';
$active_page = 'services';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/admin-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <span class="topbar-title">Services</span>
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

<div class="page-body">
    <?php if ($flashSuccess): ?>
    <div class="alert alert-success" data-auto-dismiss>
        <i class="bi bi-check-circle-fill"></i> <?= e($flashSuccess) ?>
    </div>
    <?php endif; ?>

    <div class="sk-card mb-4 services-filter-card">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div class="f-group service-search-group" style="flex:1;min-width:180px;margin-bottom:0;position:relative;">
                <label class="f-label">Search Service / Category / Duration</label>
                <input
                    type="text"
                    name="search"
                    class="f-input"
                    id="serviceSearchInput"
                    autocomplete="off"
                    placeholder="Service name, category, or duration..."
                    value="<?= e($search) ?>"
                    oninput="handleServiceSearchInput(this)"
                    onfocus="filterServiceSuggestions(this.value)"
                    onkeydown="handleServiceSearchKeydown(event)"
                >
                <div class="service-search-dropdown" id="serviceSearchDropdown" style="display:none;"></div>
            </div>
            <div class="f-group" style="min-width:170px;margin-bottom:0;">
                <label class="f-label">Category</label>
                <select name="category" class="f-select" onchange="clearServiceSearchAndSubmit(this)">
                    <option value="all" <?= $categoryFilter === 'all' ? 'selected' : '' ?>>All</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category) ?>" <?= $categoryFilter === $category ? 'selected' : '' ?>>
                        <?= e($category) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <div class="srvc-tb-title"><?= e($srvcTitle) ?></div>
    <?php if (empty($services)): ?>
    <div class="empty-state sk-card">
        <i class="bi bi-grid-3x3-gap"></i>
        <p>No services found.</p>
    </div>
    <?php else: ?>
    <div class="table-wrap appt-table-wrap">
        <table class="appt-table services-table">
            <thead>
                <tr>
                    <th>Service Name</th>
                    <th>Category</th>
                    <th>Price (PHP)</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $service): ?>
                <?php
                $serviceName = $service['name'];
                $servicePrice = (float) $service['price'];
                $isActive = (int) $service['is_active'] === 1;
                ?>
                <tr>
                    <td style="font-weight:500;"><?= e($serviceName) ?></td>
                    <td><?= e($service['category']) ?></td>
                    <td>
                        <span style="font-family:var(--font-b); font-weight:700;">
                            <?= $servicePrice > 0 ? format_peso($servicePrice) : '-' ?>
                        </span>
                    </td>
                    <td><?= (int) $service['duration_minutes'] ?> min</td>
                    <td>
                        <span class="sk-badge <?= $isActive ? 'badge-completed' : 'badge-cancelled' ?>">
                            <?= $isActive ? 'Active' : 'Hidden' ?>
                        </span>
                    </td>
                    <td>
                        <button class="btn-white btn-sm" onclick="openEditService(<?= $service['id'] ?>, '<?= e(addslashes($serviceName)) ?>', <?= $servicePrice ?>, <?= (int) $service['duration_minutes'] ?>, <?= $isActive ? 1 : 0 ?>)">
                            <i class="bi bi-pencil-fill"></i> Edit
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="editServiceModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Service</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="svcError" class="alert alert-error" style="display:none;"></div>
                <p style="font-size:14px;font-weight:600;color:var(--n800);margin-bottom:16px;" id="svcName"></p>
                <div class="f-group">
                    <label class="f-label">Price (PHP)</label>
                    <input type="number" id="svcPrice" class="f-input" min="0" step="0.01" placeholder="0.00">
                    <div class="f-hint">Set to 0 to show "Ask us" on the landing page.</div>
                </div>
                <div class="f-group">
                    <label class="f-label">Duration (minutes)</label>
                    <input type="number" id="svcDuration" class="f-input" min="5" max="480" step="5">
                </div>
                <div class="f-group">
                    <label class="f-label">Visibility</label>
                    <select id="svcActive" class="f-select">
                        <option value="1">Active (visible to patients)</option>
                        <option value="0">Hidden (not bookable)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-primary btn-sm" id="svcSaveBtn" onclick="saveService()">
                    <i class="bi bi-floppy-fill"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let editSvcId = null;
const serviceSearchSuggestions = <?= json_encode($searchSuggestions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function clearServiceSearchAndSubmit(selectEl) {
    const input = document.getElementById('serviceSearchInput');
    const dropdown = document.getElementById('serviceSearchDropdown');
    if (input) input.value = '';
    if (dropdown) dropdown.style.display = 'none';
    selectEl.form.submit();
}

function handleServiceSearchInput(inputEl) {
    if (inputEl.value.trim()) {
        const form = inputEl.form;
        const category = form.querySelector('[name="category"]');
        const status = form.querySelector('[name="status"]');
        const sort = form.querySelector('[name="sort"]');
        if (category) category.value = 'all';
        if (status) status.value = 'all';
        if (sort) sort.value = 'category_asc';
    }
    filterServiceSuggestions(inputEl.value);
}

function openEditService(id, name, price, duration, isActive) {
    editSvcId = id;

    document.getElementById('svcName').textContent = name;
    document.getElementById('svcPrice').value = price;
    document.getElementById('svcDuration').value = duration;
    document.getElementById('svcActive').value = isActive;
    document.getElementById('svcError').style.display = 'none';

    new bootstrap.Modal(document.getElementById('editServiceModal')).show();
}

function filterServiceSuggestions(value) {
    const dropdown = document.getElementById('serviceSearchDropdown');
    const input = document.getElementById('serviceSearchInput');
    if (!dropdown || !input) return;

    const term = (value || '').trim().toLowerCase();
    dropdown.innerHTML = '';

    if (!term) {
        dropdown.style.display = 'none';
        return;
    }

    const matches = serviceSearchSuggestions
        .filter(item => item.toLowerCase().includes(term))
        .slice(0, 8);

    if (!matches.length) {
        dropdown.style.display = 'none';
        return;
    }

    matches.forEach(match => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'service-search-item';
        item.textContent = match;
        item.addEventListener('click', () => {
            input.value = match;
            dropdown.style.display = 'none';
            input.form.submit();
        });
        dropdown.appendChild(item);
    });

    dropdown.style.display = 'flex';
}

function handleServiceSearchKeydown(e) {
    if (e.key === 'Escape') {
        const dropdown = document.getElementById('serviceSearchDropdown');
        if (dropdown) dropdown.style.display = 'none';
        return;
    }

    if (e.key === 'Enter') {
        const dropdown = document.getElementById('serviceSearchDropdown');
        if (dropdown) dropdown.style.display = 'none';
    }
}

document.addEventListener('click', (e) => {
    const group = document.querySelector('.service-search-group');
    const dropdown = document.getElementById('serviceSearchDropdown');
    if (group && dropdown && !group.contains(e.target)) {
        dropdown.style.display = 'none';
    }
});

async function saveService() {
    const price = parseFloat(document.getElementById('svcPrice').value);
    const duration = parseInt(document.getElementById('svcDuration').value, 10);
    const isActive = parseInt(document.getElementById('svcActive').value, 10);
    const errorBox = document.getElementById('svcError');

    if (Number.isNaN(price) || price < 0) {
        errorBox.textContent = 'Please enter a valid price.';
        errorBox.style.display = 'block';
        return;
    }

    if (Number.isNaN(duration) || duration < 5) {
        errorBox.textContent = 'Duration must be at least 5 minutes.';
        errorBox.style.display = 'block';
        return;
    }

    const button = document.getElementById('svcSaveBtn');
    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    const data = await ajaxPost('<?= BASE_URL ?>/api/save-service.php', {
        service_id: editSvcId,
        price,
        duration_minutes: duration,
        is_active: isActive
    });

    if (data.success) {
        window.location.reload();
        return;
    }

    errorBox.textContent = data.message || 'Something went wrong.';
    errorBox.style.display = 'block';
    button.disabled = false;
    button.innerHTML = '<i class="bi bi-floppy-fill"></i> Save Changes';
}
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
