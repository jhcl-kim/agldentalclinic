<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

$search = Sanitizer::text($_GET['search'] ?? '');
$filter = Sanitizer::enum($_GET['filter'] ?? 'all', ['all', 'active', 'inactive']);

if ($search !== '') {
    $filter = 'all';
}

$where = ['role = "patient"'];
$params = [];

if ($filter === 'active') {
    $where[] = 'is_active = 1';
}

if ($filter === 'inactive') {
    $where[] = 'is_active = 0';
}

if ($search) {
    $where[] = '(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like, $like];
}

$stmt = db()->prepare(
    'SELECT
        id,
        first_name,
        last_name,
        email,
        phone,
        created_at,
        is_active,
        is_verified,
        profile_photo,
        (SELECT COUNT(*) FROM appointments WHERE patient_id = users.id) AS appt_count
     FROM users
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY created_at DESC'
);
$stmt->execute($params);
$patients = $stmt->fetchAll();

$searchRows = db()->query(
    'SELECT DISTINCT
        first_name,
        last_name,
        email,
        phone
     FROM users
     WHERE role = "patient"
     ORDER BY created_at DESC
     LIMIT 250'
)->fetchAll();

$searchSuggestions = [];
foreach ($searchRows as $row) {
    $fullName = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    if ($fullName !== '') {
        $searchSuggestions[] = $fullName;
    }
    if (!empty($row['email'])) {
        $searchSuggestions[] = $row['email'];
    }
    if (!empty($row['phone'])) {
        $searchSuggestions[] = $row['phone'];
    }
}
$searchSuggestions = array_values(array_unique(array_filter($searchSuggestions)));

$patientsTitle = 'Patients';
if ($search !== '') {
    $patientsTitle = 'Search: ' . $search;
} elseif ($filter !== 'all') {
    $patientsTitle = 'Status: ' . ucfirst($filter);
}

$flashSuccess = get_flash('success');
$page_title = 'Patients';
$active_page = 'patients';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/admin-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <span class="topbar-title">Patients</span>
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
                <label class="f-label">Search Patient / Email / Phone</label>
                <input
                    type="text"
                    name="search"
                    class="f-input"
                    id="patientSearchInput"
                    autocomplete="off"
                    placeholder="Name, email, or phone..."
                    value="<?= e($search) ?>"
                    oninput="handlePatientSearchInput(this)"
                    onfocus="filterPatientSuggestions(this.value)"
                    onkeydown="handlePatientSearchKeydown(event)"
                >
                <div class="service-search-dropdown" id="patientSearchDropdown" style="display:none;"></div>
            </div>
            <div class="f-group" style="min-width:160px;margin-bottom:0;">
                <label class="f-label">Status</label>
                <select name="filter" class="f-select" onchange="clearPatientSearchAndSubmit(this)">
                    <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>All</option>
                    <option value="active" <?= $filter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
        </form>
    </div>

    <div class="srvc-tb-title"><?= e($patientsTitle) ?></div>
    <?php if (empty($patients)): ?>
    <div class="empty-state sk-card">
        <i class="bi bi-people"></i>
        <p>No patients found.</p>
    </div>
    <?php else: ?>
    <div class="table-wrap appt-table-wrap">
        <table class="appt-table patients-table">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Appointments</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($patients as $patient): ?>
                <?php
                $fullName = trim($patient['first_name'] . ' ' . $patient['last_name']);
                $phone = $patient['phone'] ?: '-';
                $isActive = (int) $patient['is_active'] === 1;
                ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="avatar" style="width:32px;height:32px;font-size:11px;flex-shrink:0;">
                                <?php if ($patient['profile_photo']): ?>
                                <img src="<?= profile_photo_url($patient['profile_photo']) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">
                                <?php else: ?>
                                <?= get_initials($patient['first_name'], $patient['last_name']) ?>
                                <?php endif; ?>
                            </div>
                            <span style="font-weight:500;">
                                <?= e($fullName) ?>
                                <?php if (!(int) $patient['is_verified']): ?>
                                <span style="font-size:10px;color:var(--muted);">(unverified)</span>
                                <?php endif; ?>
                            </span>
                        </div>
                    </td>
                    <td style="color:var(--muted);"><?= e($patient['email']) ?></td>
                    <td style="color:var(--muted);"><?= e($phone) ?></td>
                    <td style="text-align:center;"><?= (int) $patient['appt_count'] ?></td>
                    <td>
                        <span class="sk-badge <?= $isActive ? 'badge-completed' : 'badge-cancelled' ?>">
                            <?= $isActive ? 'Active' : 'Inactive' ?>
                        </span>
                    </td>
                    <td style="color:var(--muted);font-size:12px;"><?= format_date(substr($patient['created_at'], 0, 10)) ?></td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="<?= BASE_URL ?>/admin/patient-detail.php?id=<?= $patient['id'] ?>" class="btn-white btn-sm">
                                <i class="bi bi-eye"></i>
                            </a>
                            <button class="btn-sm <?= $isActive ? 'btn-danger' : 'btn-primary' ?>" onclick="openToggleModal(<?= $patient['id'] ?>, '<?= e(addslashes($fullName)) ?>', <?= $isActive ? 1 : 0 ?>)">
                                <?= $isActive ? 'Deactivate' : 'Activate' ?>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="toggleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="toggleTitle">Toggle Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="toggleError" class="alert alert-error" style="display:none;"></div>
                <p style="font-size:14px;color:var(--muted);" id="toggleMsg"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-primary btn-sm" id="toggleBtn" onclick="submitToggle()">Confirm</button>
            </div>
        </div>
    </div>
</div>

<script>
const patientSearchSuggestions = <?= json_encode($searchSuggestions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
let togglePatientId = null;
let toggleNewStatus = null;

function clearPatientSearchAndSubmit(selectEl) {
    const input = document.getElementById('patientSearchInput');
    const dropdown = document.getElementById('patientSearchDropdown');
    if (input) input.value = '';
    if (dropdown) dropdown.style.display = 'none';
    selectEl.form.submit();
}

function handlePatientSearchInput(inputEl) {
    if (inputEl.value.trim()) {
        const form = inputEl.form;
        const filter = form.querySelector('[name="filter"]');
        if (filter) filter.value = 'all';
    }
    filterPatientSuggestions(inputEl.value);
}

function filterPatientSuggestions(value) {
    const dropdown = document.getElementById('patientSearchDropdown');
    const input = document.getElementById('patientSearchInput');
    if (!dropdown || !input) return;

    const term = (value || '').trim().toLowerCase();
    dropdown.innerHTML = '';

    if (!term) {
        dropdown.style.display = 'none';
        return;
    }

    const matches = patientSearchSuggestions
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

function handlePatientSearchKeydown(e) {
    if (e.key === 'Escape') {
        const dropdown = document.getElementById('patientSearchDropdown');
        if (dropdown) dropdown.style.display = 'none';
        return;
    }

    if (e.key === 'Enter') {
        const dropdown = document.getElementById('patientSearchDropdown');
        if (dropdown) dropdown.style.display = 'none';
    }
}

document.addEventListener('click', (e) => {
    const group = document.querySelector('.service-search-group');
    const dropdown = document.getElementById('patientSearchDropdown');
    if (group && dropdown && !group.contains(e.target)) {
        dropdown.style.display = 'none';
    }
});

function openToggleModal(id, name, isActive) {
    const action = isActive ? 'deactivate' : 'activate';

    togglePatientId = id;
    toggleNewStatus = isActive ? 0 : 1;

    document.getElementById('toggleTitle').textContent = (isActive ? 'Deactivate' : 'Activate') + ' Account';
    document.getElementById('toggleMsg').innerHTML = `Are you sure you want to <strong>${action}</strong> the account of <strong>${name}</strong>?`;
    document.getElementById('toggleError').style.display = 'none';
    document.getElementById('toggleBtn').textContent = 'Confirm';

    new bootstrap.Modal(document.getElementById('toggleModal')).show();
}

async function submitToggle() {
    const button = document.getElementById('toggleBtn');
    const errorBox = document.getElementById('toggleError');

    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    const data = await ajaxPost('<?= BASE_URL ?>/api/toggle-patient.php', {
        patient_id: togglePatientId,
        is_active: toggleNewStatus
    });

    if (data.success) {
        window.location.reload();
        return;
    }

    errorBox.textContent = data.message || 'Something went wrong.';
    errorBox.style.display = 'block';
    button.disabled = false;
    button.textContent = 'Confirm';
}
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
