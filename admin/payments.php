<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_admin();

$allowed_filters = ['all', 'paid', 'unpaid', 'refunded'];
$allowed_methods = ['all', 'online', 'cash'];

$filter = Sanitizer::enum($_GET['filter'] ?? 'all', $allowed_filters);
$method = Sanitizer::enum($_GET['method'] ?? 'all', $allowed_methods);
$search = Sanitizer::text($_GET['search'] ?? '');

$where = ['1=1'];
$params = [];

if ($filter !== 'all') {
    $where[] = 'p.p_status = ?';
    $params[] = $filter;
}

if ($method !== 'all') {
    $where[] = 'p.method = ?';
    $params[] = $method;
}

if ($search !== '') {
    $where[] = '(
        u.first_name LIKE ?
        OR u.last_name LIKE ?
        OR CONCAT(u.first_name, " ", u.last_name) LIKE ?
        OR s.name LIKE ?
        OR DATE_FORMAT(a.appointment_date, "%Y-%m-%d") LIKE ?
        OR DATE_FORMAT(a.appointment_date, "%M") LIKE ?
        OR DATE_FORMAT(a.appointment_date, "%b") LIKE ?
        OR DATE_FORMAT(p.created_at, "%Y-%m-%d") LIKE ?
        OR DATE_FORMAT(p.paid_at, "%Y-%m-%d") LIKE ?
    )';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$stmt = db()->prepare(
    'SELECT p.*, a.appointment_date, a.a_status,
            s.name AS service_name,
            u.first_name, u.last_name
     FROM payments p
     JOIN appointments a ON a.id = p.appointment_id
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY p.created_at DESC
     LIMIT 200'
);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$searchRows = db()->query(
    'SELECT DISTINCT
        u.first_name,
        u.last_name,
        s.name AS service_name,
        a.appointment_date,
        p.created_at,
        p.paid_at
     FROM payments p
     JOIN appointments a ON a.id = p.appointment_id
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     ORDER BY p.created_at DESC
     LIMIT 250'
)->fetchAll();

$searchSuggestions = [];
foreach ($searchRows as $row) {
    $fullName = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    if ($fullName !== '') {
        $searchSuggestions[] = $fullName;
    }
    if (!empty($row['service_name'])) {
        $searchSuggestions[] = $row['service_name'];
    }
    if (!empty($row['appointment_date'])) {
        $searchSuggestions[] = format_date($row['appointment_date']);
        $searchSuggestions[] = date('F', strtotime($row['appointment_date']));
        $searchSuggestions[] = date('M', strtotime($row['appointment_date']));
    }
    if (!empty($row['created_at'])) {
        $searchSuggestions[] = format_date(substr($row['created_at'], 0, 10));
    }
    if (!empty($row['paid_at'])) {
        $searchSuggestions[] = format_date(substr($row['paid_at'], 0, 10));
    }
}
$searchSuggestions = array_values(array_unique(array_filter($searchSuggestions)));

$summary = db()->query(
    'SELECT
        COALESCE(SUM(
            CASE
                WHEN p.p_status = "paid"
                     OR (p.method = "cash" AND a.a_status IN ("confirmed", "completed") AND p.p_status <> "refunded")
                THEN p.amount
                ELSE 0
            END
        ), 0) AS total_revenue,
        COALESCE(SUM(CASE WHEN p.p_status = "unpaid" THEN p.amount ELSE 0 END), 0) AS total_receivables,
        COALESCE(SUM(
            CASE
                WHEN p.p_status = "paid"
                     OR (p.method = "cash" AND a.a_status IN ("confirmed", "completed") AND p.p_status <> "refunded")
                THEN 1
                ELSE 0
            END
        ), 0) AS total_revenue_count,
        COALESCE(SUM(CASE WHEN p.p_status = "unpaid" THEN 1 ELSE 0 END), 0) AS total_receivables_count
     FROM payments p
     JOIN appointments a ON a.id = p.appointment_id'
)->fetch();

$total_revenue = (float) ($summary['total_revenue'] ?? 0);
$total_receivables = (float) ($summary['total_receivables'] ?? 0);
$total_revenue_count = (int) ($summary['total_revenue_count'] ?? 0);
$total_receivables_count = (int) ($summary['total_receivables_count'] ?? 0);

$net_income = $total_revenue + $total_receivables;
$net_transactions_count = $total_revenue_count + $total_receivables_count;

$monthlySummary = db()->query(
    'SELECT
        COALESCE(SUM(
            CASE
                WHEN p.p_status = "paid"
                     OR (p.method = "cash" AND a.a_status IN ("confirmed", "completed") AND p.p_status <> "refunded")
                THEN p.amount
                ELSE 0
            END
        ), 0) AS month_revenue,
        COALESCE(SUM(CASE WHEN p.p_status = "unpaid" THEN p.amount ELSE 0 END), 0) AS month_receivables
     FROM payments p
     JOIN appointments a ON a.id = p.appointment_id
     WHERE a.appointment_date >= DATE_FORMAT(CURDATE(), "%Y-%m-01")
       AND a.appointment_date < DATE_ADD(DATE_FORMAT(CURDATE(), "%Y-%m-01"), INTERVAL 1 MONTH)'
)->fetch();

$month_revenue = (float) ($monthlySummary['month_revenue'] ?? 0);
$month_receivables = (float) ($monthlySummary['month_receivables'] ?? 0);
$month_net_income = $month_revenue + $month_receivables;

$page_title = 'Payments';
$active_page = 'payments';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/admin-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <span class="topbar-title">Payments</span>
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
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-label">Total Revenue</div>
                <div class="stat-val" style="font-size:20px;"><?= format_peso($total_revenue) ?></div>
                <div class="stat-sub"><?= number_format($total_revenue_count) ?> paid appointment<?= $total_revenue_count === 1 ? '' : 's' ?></div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-label">Cash Receivables</div>
                <div class="stat-val" style="font-size:20px;"><?= format_peso($total_receivables) ?></div>
                <div class="stat-sub"><?= number_format($total_receivables_count) ?> unpaid appointment<?= $total_receivables_count === 1 ? '' : 's' ?> (online + cash)</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-label">Net Income</div>
                <div class="stat-val" style="font-size:20px;"><?= format_peso($net_income) ?></div>
                <div class="stat-sub"><?= number_format($net_transactions_count) ?> transaction<?= $net_transactions_count === 1 ? '' : 's' ?> (paid + receivable)</div>
            </div>
        </div>
    </div>

    <div class="stat-label" style="font-size:12px;margin-bottom:10px;">Monthly Report</div>
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-label">Current Month Revenue</div>
                <div class="stat-val" style="font-size:20px;"><?= format_peso($month_revenue) ?></div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-label">Current Month Receivables</div>
                <div class="stat-val" style="font-size:20px;"><?= format_peso($month_receivables) ?></div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div class="stat-label">Current Month Net Income</div>
                <div class="stat-val" style="font-size:20px;"><?= format_peso($month_net_income) ?></div>
            </div>
        </div>
    </div>

    <div class="sk-card mb-4 services-filter-card">
        <div style="display:flex;gap:12px;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;flex:1 1 auto;">
            <div class="f-group" style="min-width:130px;margin-bottom:0;">
                <label class="f-label">Status</label>
                <select name="filter" class="f-select" onchange="this.form.submit()">
                    <?php foreach ($allowed_filters as $status): ?>
                    <option value="<?= $status ?>" <?= $filter === $status ? 'selected' : '' ?>>
                        <?= ucfirst($status) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="f-group" style="min-width:130px;margin-bottom:0;">
                <label class="f-label">Method</label>
                <select name="method" class="f-select" onchange="this.form.submit()">
                    <?php foreach ($allowed_methods as $payment_method): ?>
                    <option value="<?= $payment_method ?>" <?= $method === $payment_method ? 'selected' : '' ?>>
                        <?= ucfirst($payment_method) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($filter !== 'all' || $method !== 'all'): ?>
            <a href="?" class="btn-white" style="height:40px;">Clear</a>
            <?php endif; ?>
        </form>
        <form method="GET" style="display:flex;gap:10px;align-items:flex-end;flex:0 1 33%;min-width:260px;" class="payment-search-form">
            <div class="f-group payment-search-group" style="margin-bottom:0;flex:1;position:relative;">
                <label class="f-label">Search</label>
                <input
                    type="text"
                    name="search"
                    class="f-input"
                    id="paymentSearchInput"
                    autocomplete="off"
                    placeholder="Patient, service, or date..."
                    value="<?= e($search) ?>"
                    oninput="handlePaymentSearchInput(this)"
                    onfocus="filterPaymentSuggestions(this.value)"
                    onkeydown="handlePaymentSearchKeydown(event)"
                >
                <div class="service-search-dropdown" id="paymentSearchDropdown" style="display:none;"></div>
            </div>
            <button type="submit" class="btn-white" style="height:40px;">
                <i class="bi bi-search"></i>
            </button>
            <?php if ($search !== ''): ?>
            <a href="?" class="btn-white" style="height:40px;">Clear</a>
            <?php endif; ?>
        </form>
        </div>
    </div>

    <?php if (empty($payments)): ?>
    <div class="empty-state sk-card">
        <i class="bi bi-receipt"></i>
        <p>No payment records found.</p>
    </div>
    <?php else: ?>
    <div class="table-wrap appt-table-wrap">
        <table class="appt-table">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Service</th>
                    <th>Date</th>
                    <th>Method</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Paid On</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $payment): ?>
                <?php $patient_name = $payment['first_name'] . ' ' . $payment['last_name']; ?>
                <tr>
                    <td style="font-weight:500;"><?= e($patient_name) ?></td>
                    <td><?= e($payment['service_name']) ?></td>
                    <td><?= format_date($payment['appointment_date']) ?></td>
                    <td><?= $payment['method'] === 'online' ? 'Online' : 'Cash' ?></td>
                    <td style="font-family:var(--font-d);font-weight:700;"><?= format_peso($payment['amount']) ?></td>
                    <td>
                        <?= status_badge($payment['p_status']) ?>
                        <?php if ($payment['p_status'] === 'unpaid' && $payment['method'] === 'cash'): ?>
                        <button
                            class="btn-white btn-sm ms-1"
                            onclick="openMarkPaidModal(<?= $payment['appointment_id'] ?>, <?= $payment['id'] ?>, '<?= e(addslashes($patient_name)) ?>')"
                        >
                            Mark Paid
                        </button>
                        <?php endif; ?>
                    </td>
                    <td style="color:var(--muted);font-size:12px;">
                        <?= $payment['paid_at'] ? format_date(substr($payment['paid_at'], 0, 10)) : '-' ?>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/admin/appointment-detail.php?id=<?= $payment['appointment_id'] ?>" class="btn-white btn-sm">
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

<div class="modal fade" id="markPaidModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cash-coin me-2"></i>Confirm Cash Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="mpError" class="alert alert-error" style="display:none;"></div>
                <p style="font-size:14px;color:var(--muted);">
                    Confirm that <strong id="mpPatient"></strong> has paid cash at the clinic?
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-primary btn-sm" id="mpBtn" onclick="submitMarkPaid()">
                    <i class="bi bi-check-circle-fill"></i> Confirm
                </button>
            </div>
        </div>
    </div>
</div>

<script>
const paymentSearchSuggestions = <?= json_encode($searchSuggestions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
let mpApptId = null;
let mpPayId = null;

function handlePaymentSearchInput(inputEl) {
    filterPaymentSuggestions(inputEl.value);
}

function filterPaymentSuggestions(value) {
    const dropdown = document.getElementById('paymentSearchDropdown');
    const input = document.getElementById('paymentSearchInput');
    if (!dropdown || !input) return;

    const term = (value || '').trim().toLowerCase();
    dropdown.innerHTML = '';

    if (!term) {
        dropdown.style.display = 'none';
        return;
    }

    const matches = paymentSearchSuggestions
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

function handlePaymentSearchKeydown(e) {
    if (e.key === 'Escape') {
        const dropdown = document.getElementById('paymentSearchDropdown');
        if (dropdown) dropdown.style.display = 'none';
        return;
    }

    if (e.key === 'Enter') {
        const dropdown = document.getElementById('paymentSearchDropdown');
        if (dropdown) dropdown.style.display = 'none';
    }
}

document.addEventListener('click', (e) => {
    const group = document.querySelector('.payment-search-group');
    const dropdown = document.getElementById('paymentSearchDropdown');
    if (group && dropdown && !group.contains(e.target)) {
        dropdown.style.display = 'none';
    }
});

function openMarkPaidModal(appointmentId, paymentId, patientName) {
    mpApptId = appointmentId;
    mpPayId = paymentId;
    document.getElementById('mpPatient').textContent = patientName;
    document.getElementById('mpError').style.display = 'none';
    new bootstrap.Modal(document.getElementById('markPaidModal')).show();
}

async function submitMarkPaid() {
    const btn = document.getElementById('mpBtn');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    const data = await ajaxPost('<?= BASE_URL ?>/api/mark-cash-paid.php', {
        appointment_id: mpApptId,
        payment_id: mpPayId
    });

    if (data.success) {
        window.location.reload();
        return;
    }

    document.getElementById('mpError').textContent = data.message;
    document.getElementById('mpError').style.display = 'block';
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Confirm';
}
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
