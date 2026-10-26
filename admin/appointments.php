<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_admin();

$allowed_filters = ['all', 'today', 'pending', 'confirmed', 'unmarked_paid', 'cancel_requested', 'completed', 'cancelled'];
$filter_labels = [
    'all' => 'All',
    'today' => 'Today',
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'unmarked_paid' => 'Unmarked Paid',
    'cancel_requested' => 'Cancel Requested',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
];
$filter = Sanitizer::enum($_GET['filter'] ?? 'all', $allowed_filters);
$search = Sanitizer::text($_GET['search'] ?? '');

if ($search !== '') {
    $filter = 'all';
}

$where = ['1=1'];
$params = [];

switch ($filter) {
    case 'today':
        $where[] = 'a.appointment_date = CURDATE()';
        break;

    case 'pending':
        $where[] = 'a.a_status = "pending"';
        break;

    case 'confirmed':
        $where[] = 'a.a_status = "confirmed"';
        break;

    case 'unmarked_paid':
        $where[] = 'a.payment_method = "cash"';
        $where[] = 'p.p_status = "unpaid"';
        break;

    case 'cancel_requested':
        $where[] = 'a.a_status = "cancel_requested"';
        break;

    case 'completed':
        $where[] = 'a.a_status = "completed"';
        break;

    case 'cancelled':
        $where[] = 'a.a_status = "cancelled"';
        break;
}

if ($search) {
    $where[] = '(
        u.first_name LIKE ?
        OR u.last_name LIKE ?
        OR CONCAT(u.first_name, " ", u.last_name) LIKE ?
        OR s.name LIKE ?
        OR DATE_FORMAT(a.appointment_date, "%Y-%m-%d") LIKE ?
        OR DATE_FORMAT(a.appointment_date, "%M") LIKE ?
        OR DATE_FORMAT(a.appointment_date, "%b") LIKE ?
        OR DATE_FORMAT(a.appointment_date, "%m") LIKE ?
        OR DATE_FORMAT(a.start_time, "%H:%i") LIKE ?
        OR DATE_FORMAT(a.start_time, "%h:%i %p") LIKE ?
        OR CONCAT(DATE_FORMAT(a.appointment_date, "%M"), " ", DATE_FORMAT(a.appointment_date, "%d"), ", ", DATE_FORMAT(a.appointment_date, "%Y")) LIKE ?
    )';
    $like = '%' . $search . '%';
    $params = [$like, $like, $like, $like, $like, $like, $like, $like, $like, $like, $like];
}

$stmt = db()->prepare(
    'SELECT a.id,
            a.appointment_date,
            a.start_time,
            a.a_status,
            a.payment_method,
            a.cancel_reason,
            s.name AS service_name,
            s.price,
            u.first_name,
            u.last_name,
            p.p_status AS payment_status,
            p.id AS payment_id
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY a.appointment_date DESC, a.start_time DESC
     LIMIT 150'
);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$searchRows = db()->query(
    'SELECT DISTINCT
        u.first_name,
        u.last_name,
        s.name AS service_name,
        a.appointment_date,
        a.start_time
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     ORDER BY a.appointment_date DESC, a.start_time DESC
     LIMIT 250'
)->fetchAll();

$searchSuggestions = [];
foreach ($searchRows as $row) {
    $searchSuggestions[] = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    if (!empty($row['service_name'])) {
        $searchSuggestions[] = $row['service_name'];
    }
    if (!empty($row['appointment_date'])) {
        $searchSuggestions[] = format_date($row['appointment_date']);
        $searchSuggestions[] = date('F', strtotime($row['appointment_date']));
        $searchSuggestions[] = date('M', strtotime($row['appointment_date']));
        $searchSuggestions[] = date('m', strtotime($row['appointment_date']));
    }
    if (!empty($row['start_time'])) {
        $searchSuggestions[] = format_time($row['start_time']);
    }
}
$searchSuggestions = array_values(array_unique(array_filter($searchSuggestions)));

$apptTitle = 'All Appointments';
if ($search !== '') {
    $apptTitle = 'Search: ' . $search;
} elseif ($filter !== 'all') {
    $apptTitle = 'Status: ' . ($filter_labels[$filter] ?? ucfirst($filter));
}

$flash_success = get_flash('success');
$page_title = 'All Appointments';
$active_page = 'appointments';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/admin-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <span class="topbar-title">All Appointments</span>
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
    <?php if ($flash_success): ?>
    <div class="alert alert-success" data-auto-dismiss>
        <i class="bi bi-check-circle-fill"></i>
        <?= e($flash_success) ?>
    </div>
    <?php endif; ?>

    <div class="sk-card mb-4 appointments-filter-card">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div class="f-group appointment-search-group" style="flex:1;min-width:180px;margin-bottom:0;position:relative;">
                <label class="f-label">Search Patient / Service / Date / Time</label>
                <input
                    type="text"
                    name="search"
                    class="f-input"
                    id="appointmentSearchInput"
                    autocomplete="off"
                    placeholder="First name, last name, service, date, month, or time..."
                    value="<?= e($search) ?>"
                    oninput="handleAppointmentSearchInput(this)"
                    onfocus="filterAppointmentSuggestions(this.value)"
                    onkeydown="handleAppointmentSearchKeydown(event)"
                >
                <div class="service-search-dropdown" id="appointmentSearchDropdown" style="display:none;"></div>
            </div>
            <div class="f-group" style="min-width:140px;margin-bottom:0;">
                <label class="f-label">Status</label>
                <select name="filter" class="f-select" onchange="clearAppointmentSearchAndSubmit(this)">
                    <?php foreach ($allowed_filters as $option): ?>
                    <option value="<?= $option ?>" <?= $filter === $option ? 'selected' : '' ?>>
                        <?= $filter_labels[$option] ?? ucfirst($option) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <div class="srvc-tb-title"><?= e($apptTitle) ?></div>

<script>
const appointmentSearchSuggestions = <?= json_encode($searchSuggestions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function clearAppointmentSearchAndSubmit(selectEl) {
    const input = document.getElementById('appointmentSearchInput');
    const dropdown = document.getElementById('appointmentSearchDropdown');
    if (input) input.value = '';
    if (dropdown) dropdown.style.display = 'none';
    selectEl.form.submit();
}

function handleAppointmentSearchInput(inputEl) {
    if (inputEl.value.trim()) {
        const form = inputEl.form;
        const filter = form.querySelector('[name="filter"]');
        if (filter) filter.value = 'all';
    }
    filterAppointmentSuggestions(inputEl.value);
}

function filterAppointmentSuggestions(value) {
    const dropdown = document.getElementById('appointmentSearchDropdown');
    const input = document.getElementById('appointmentSearchInput');
    if (!dropdown || !input) return;

    const term = (value || '').trim().toLowerCase();
    dropdown.innerHTML = '';

    if (!term) {
        dropdown.style.display = 'none';
        return;
    }

    const matches = appointmentSearchSuggestions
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

function handleAppointmentSearchKeydown(e) {
    if (e.key === 'Escape') {
        const dropdown = document.getElementById('appointmentSearchDropdown');
        if (dropdown) dropdown.style.display = 'none';
        return;
    }

    if (e.key === 'Enter') {
        const dropdown = document.getElementById('appointmentSearchDropdown');
        if (dropdown) dropdown.style.display = 'none';
    }
}

document.addEventListener('click', (e) => {
    const group = document.querySelector('.appointment-search-group');
    const dropdown = document.getElementById('appointmentSearchDropdown');
    if (group && dropdown && !group.contains(e.target)) {
        dropdown.style.display = 'none';
    }
});
</script>

    <?php if (empty($appointments)): ?>
    <div class="empty-state sk-card">
        <i class="bi bi-calendar-x"></i>
        <p>No appointments found.</p>
    </div>
    <?php else: ?>
    <div class="table-wrap appt-table-wrap">
        <table class="appt-table">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Service</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Amount</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $appt): ?>
                <?php
                $patient_name = $appt['first_name'] . ' ' . $appt['last_name'];
                $payment_status = $appt['payment_status'] ?? 'unpaid';
                $payment_badge = ($appt['payment_method'] === 'cash' && $payment_status === 'unpaid')
                    ? 'cash'
                    : $payment_status;
                ?>
                <tr>
                    <td style="font-weight:500;"><?= e($patient_name) ?></td>
                    <td><?= e($appt['service_name']) ?></td>
                    <td><?= format_date($appt['appointment_date']) ?></td>
                    <td style="color:var(--muted);"><?= format_time($appt['start_time']) ?></td>
                    <td><?= status_badge($appt['a_status']) ?></td>
                    <td>
                        <?= status_badge($payment_badge) ?>
                        <?php if ($payment_status === 'unpaid' && $appt['payment_method'] === 'cash'): ?>
                        <button
                            class="btn-white btn-sm ms-1"
                            onclick="openMarkPaidModal(<?= $appt['id'] ?>, <?= $appt['payment_id'] ?>, '<?= e(addslashes($patient_name)) ?>')"
                        >
                            Mark Paid
                        </button>
                        <?php endif; ?>
                    </td>
                    <td style="font-weight:600;"><?= format_peso($appt['price']) ?></td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <a href="<?= BASE_URL ?>/admin/appointment-detail.php?id=<?= $appt['id'] ?>" class="btn-white btn-sm">
                                <i class="bi bi-eye"></i> <?= $appt['a_status'] === 'cancel_requested' ? 'Respond' : '' ?>
                            </a>
                            <?php if ($appt['a_status'] === 'cancel_requested'): ?>
                            <button
                                class="btn-primary btn-sm"
                                onclick="openCancelRequestModal(
                                    <?= $appt['id'] ?>,
                                    '<?= e(addslashes($patient_name)) ?>',
                                    '<?= e(addslashes($appt['service_name'])) ?>',
                                    '<?= e(addslashes($payment_status)) ?>',
                                    '<?= e(addslashes($appt['payment_method'])) ?>'
                                )"
                            >
                                <i class="bi bi-arrow-repeat"></i> Act
                            </button>
                            <?php endif; ?>
                            <?php if (in_array($appt['a_status'], ['pending', 'confirmed'], true)): ?>
                            <button
                                class="btn-danger btn-sm"
                                onclick="openCancelModal(<?= $appt['id'] ?>, '<?= e(addslashes($appt['service_name'])) ?>', '<?= format_date($appt['appointment_date']) ?>')"
                            >
                                Cancel
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="cancelRequestModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-repeat me-2"></i>Respond to Cancellation Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="cancelReqError" class="alert alert-error" style="display:none;"></div>
                <p style="font-size:14px;color:var(--muted);margin-bottom:10px;">
                    <strong id="cancelReqPatient" style="color:var(--n800);"></strong> requested cancellation for
                    <strong id="cancelReqService" style="color:var(--n800);"></strong>.
                </p>
                <p id="cancelReqHelp" style="font-size:13px;color:var(--muted);margin-bottom:0;"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn-primary btn-sm" id="cancelReqBtn" onclick="submitCancelRequestAction()">
                    <i class="bi bi-check-circle-fill"></i> Confirm
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="markPaidModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-cash-coin me-2" style="color:var(--success);"></i>Mark Cash Payment as Paid
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="markPaidError" class="alert alert-error" style="display:none;"></div>
                <p style="font-size:14px;color:var(--muted);">
                    Confirm that <strong id="markPaidPatient" style="color:var(--n800);"></strong> has paid cash at the clinic?
                </p>
                <p style="font-size:13px;color:var(--muted);">
                    This will mark the payment as paid and automatically confirm the appointment.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-primary btn-sm" id="markPaidBtn" onclick="submitMarkPaid()">
                    <i class="bi bi-check-circle-fill"></i> Confirm Payment Received
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let markPaidApptId = null;
let markPaidPaymentId = null;
let cancelRequestApptId = null;

function openMarkPaidModal(apptId, paymentId, patientName) {
    markPaidApptId = apptId;
    markPaidPaymentId = paymentId;
    document.getElementById('markPaidPatient').textContent = patientName;
    document.getElementById('markPaidError').style.display = 'none';
    new bootstrap.Modal(document.getElementById('markPaidModal')).show();
}

function openCancelRequestModal(apptId, patientName, serviceName, paymentStatus, paymentMethod) {
    cancelRequestApptId = apptId;
    document.getElementById('cancelReqPatient').textContent = patientName;
    document.getElementById('cancelReqService').textContent = serviceName;
    document.getElementById('cancelReqError').style.display = 'none';

    const isPaidOnline = paymentStatus === 'paid' && paymentMethod === 'online';
    document.getElementById('cancelReqHelp').textContent = isPaidOnline
        ? 'This will send a refund request to PayMongo. The appointment will be cancelled once PayMongo confirms the refund.'
        : 'This will approve the cancellation request immediately.';

    document.getElementById('cancelReqBtn').innerHTML = isPaidOnline
        ? '<i class="bi bi-arrow-repeat"></i> Send Refund'
        : '<i class="bi bi-check-circle-fill"></i> Approve Cancellation';

    new bootstrap.Modal(document.getElementById('cancelRequestModal')).show();
}

async function submitCancelRequestAction() {
    const btn = document.getElementById('cancelReqBtn');
    const errEl = document.getElementById('cancelReqError');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';

    const data = await ajaxPost('<?= BASE_URL ?>/api/process-cancel-request.php', {
        appointment_id: cancelRequestApptId
    });

    if (data.success) {
        window.location.reload();
        return;
    }

    errEl.textContent = data.message || 'Something went wrong.';
    errEl.style.display = 'block';
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Confirm';
}

async function submitMarkPaid() {
    const btn = document.getElementById('markPaidBtn');
    const errEl = document.getElementById('markPaidError');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';

    const data = await ajaxPost('<?= BASE_URL ?>/api/mark-cash-paid.php', {
        appointment_id: markPaidApptId,
        payment_id: markPaidPaymentId
    });

    if (data.success) {
        window.location.reload();
        return;
    }

    errEl.textContent = data.message || 'Something went wrong.';
    errEl.style.display = 'block';
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Confirm Payment Received';
}
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
