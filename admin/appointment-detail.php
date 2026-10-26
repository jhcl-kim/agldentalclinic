<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_admin();

$appt_id = Sanitizer::int($_GET['id'] ?? 0);
if (!$appt_id) {
    redirect(BASE_URL . '/admin/appointments.php');
}

$stmt = db()->prepare(
    'SELECT a.*, s.name AS service_name, s.price,
            u.first_name, u.last_name, u.email, u.phone, u.blood_type,
            u.allergies, u.medical_conditions,
            p.id AS payment_id, p.p_status AS payment_status, p.method AS pay_method,
            p.amount, p.paid_at,
            cb.first_name AS cb_first, cb.last_name AS cb_last, cb.role AS cb_role
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     LEFT JOIN users cb ON cb.id = a.cancelled_by
     WHERE a.id = ?'
);
$stmt->execute([$appt_id]);
$appt = $stmt->fetch();

if (!$appt) {
    redirect(BASE_URL . '/admin/appointments.php');
}

$payment_status = $appt['payment_status'] ?? 'unpaid';
$payment_method = $appt['pay_method'] ?? 'cash';
$amount = $appt['amount'] ?? $appt['price'];
$patient_name = $appt['first_name'] . ' ' . $appt['last_name'];
$can_cancel = in_array($appt['a_status'], ['pending', 'confirmed'], true);
$has_cancel_request = $appt['a_status'] === 'cancel_requested';
$can_mark_cash_paid = $payment_status === 'unpaid' && $payment_method === 'cash';
$is_paid_online_cancel_request = $has_cancel_request && $payment_status === 'paid' && $payment_method === 'online';
$is_paid_cancel_request = $has_cancel_request && $payment_status === 'paid';

$appointment_rows = [
    ['Patient', e($patient_name)],
    ['Service', e($appt['service_name'])],
    ['Date', format_date($appt['appointment_date'])],
    ['Time', format_time($appt['start_time']) . ' – ' . format_time($appt['end_time'])],
    ['Status', status_badge($appt['a_status'])],
];

$cancel_action_label = $is_paid_online_cancel_request
    ? 'Send PayMongo Refund'
    : ($is_paid_cancel_request ? 'Mark Refunded & Cancel' : 'Approve Cancellation');

$cancel_help_text = $is_paid_online_cancel_request
    ? 'This will send a refund request to PayMongo. The appointment stays in cancel-requested status until PayMongo confirms the refund through webhook.'
    : ($is_paid_cancel_request
        ? 'Confirm that the refund has been completed. This will mark the payment as refunded and cancel the appointment.'
        : 'Confirm this cancellation request. This will cancel the appointment.');

$page_title = 'Appointment Detail';
$active_page = 'appointments';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/admin-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <div>
            <a href="<?= BASE_URL ?>/admin/appointments.php" style="font-size:12px;color:var(--muted);text-decoration:none;">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
            <span class="topbar-title d-block">Appointment Detail</span>
        </div>
    </div>
    <div class="top-right">
        <a href="<?= BASE_URL ?>/admin/notifications.php" class="topbar-notif <?= $active === 'notifications' ? 'active' : '' ?>" style="margin:0; display:flex; flex-direction: row; justify-content: flex-start;">
            <i class="bi bi-bell-fill" style="font-size:25px;"></i>
            <?php if ($unread_notifications > 0): ?>
            <span id="sidebarNotifBadge" class="sidebar-notif-badge" data-count="<?= $unread_notifications ?>" style="margin:0; align-self:flex-start;"></span>
            <?php endif; ?>
        </a>
        <div class="topbar-right">
            <?= status_badge($appt['a_status']) ?>
            <?php require ROOT_PATH . '/assets/partials/admin-account-dropdown.php'; ?>
        </div>
    </div>
</div>

<div class="page-body">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="sk-card mb-4">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:14px;">
                    Appointment Info
                </div>
                <div style="display:flex;flex-direction:column;gap:10px;font-size:13px;">
                    <?php foreach ($appointment_rows as [$label, $value]): ?>
                    <div style="display:flex;justify-content:space-between;padding-bottom:8px;border-bottom:1px solid var(--n50);">
                        <span style="color:var(--muted);"><?= $label ?></span>
                        <span style="font-weight:500;"><?= $value ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($appt['dentist_notes']): ?>
            <div class="sk-card mb-4">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:12px;">
                    Dentist Notes
                </div>
                <p style="font-size:14px;line-height:1.7;white-space:pre-wrap;">
                    <?= e($appt['dentist_notes']) ?>
                </p>
            </div>
            <?php endif; ?>

            <?php if ($has_cancel_request): ?>
            <div class="alert alert-error mb-4">
                <i class="bi bi-hourglass-split"></i>
                <div>
                    Patient requested cancellation.<br>
                    Reason: <?= e($appt['cancel_reason']) ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($appt['a_status'] === 'cancelled'): ?>
            <div class="alert alert-error mb-4">
                <i class="bi bi-x-circle-fill"></i>
                <div>
                    Cancelled by <?= e($appt['cb_role'] ?? '') ?> (<?= e(($appt['cb_first'] ?? '') . ' ' . ($appt['cb_last'] ?? '')) ?>)
                    <br>Reason: <?= e($appt['cancel_reason']) ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2 flex-wrap">
                <?php if ($can_cancel): ?>
                <button
                    class="btn-danger"
                    onclick="openCancelModal(<?= $appt_id ?>, '<?= e(addslashes($appt['service_name'])) ?>', '<?= format_date($appt['appointment_date']) ?>')"
                >
                    <i class="bi bi-x-circle"></i> Cancel
                </button>
                <?php endif; ?>

                <?php if ($has_cancel_request): ?>
                <button class="btn-primary" onclick="openApproveCancelModal()">
                    <i class="bi bi-arrow-repeat"></i> <?= $cancel_action_label ?>
                </button>
                <?php endif; ?>

                <?php if ($can_mark_cash_paid): ?>
                <button class="btn-primary" onclick="openMarkPaidModal()">
                    <i class="bi bi-cash-coin"></i> Mark Cash Paid
                </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="sk-card mb-4">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:14px;">
                    Payment
                </div>
                <div style="display:flex;flex-direction:column;gap:10px;font-size:13px;">
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Amount</span>
                        <span style="font-family:var(--font-d);font-size:18px;font-weight:700;">
                            <?= format_peso($amount) ?>
                        </span>
                    </div>
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Method</span>
                        <span><?= $payment_method === 'online' ? 'Online' : 'Cash' ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span style="color:var(--muted);">Status</span>
                        <?= status_badge($payment_status) ?>
                    </div>
                    <?php if ($appt['paid_at']): ?>
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Paid on</span>
                        <span><?= format_date(substr($appt['paid_at'], 0, 10)) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sk-card">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:12px;">
                    Patient
                </div>
                <div style="font-size:14px;font-weight:600;color:var(--n800);margin-bottom:4px;">
                    <?= e($patient_name) ?>
                </div>
                <div style="font-size:12px;color:var(--muted);margin-bottom:2px;">
                    <?= e($appt['email']) ?>
                </div>
                <?php if ($appt['phone']): ?>
                <div style="font-size:12px;color:var(--muted);margin-bottom:10px;">
                    <?= e($appt['phone']) ?>
                </div>
                <?php endif; ?>
                <?php if ($appt['allergies']): ?>
                <div style="background:#FEF6E4;border:1px solid #E8C87A;border-radius:8px;padding:8px 10px;font-size:12px;color:#8A5A10;">
                    Allergies: <?= e($appt['allergies']) ?>
                </div>
                <?php endif; ?>
                <div style="margin-top:12px;">
                    <a href="<?= BASE_URL ?>/admin/patient-detail.php?id=<?= $appt['patient_id'] ?>" class="btn-white btn-sm">
                        <i class="bi bi-person-fill"></i> View Patient Record
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="approveCancelModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-repeat me-2"></i>Finalize Cancellation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="acError" class="alert alert-error" style="display:none;"></div>
                <p style="font-size:14px;color:var(--muted);"><?= $cancel_help_text ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Back</button>
                <button type="button" class="btn-primary btn-sm" id="acBtn" onclick="approveCancelRequest()">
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
                    <i class="bi bi-cash-coin me-2"></i>Confirm Cash Payment
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="mpError" class="alert alert-error" style="display:none;"></div>
                <p style="font-size:14px;color:var(--muted);">
                    Confirm that <strong><?= e($patient_name) ?></strong> has paid
                    <strong><?= format_peso($amount) ?></strong> cash at the clinic?
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-primary btn-sm" id="mpBtn" onclick="doMarkPaid()">
                    <i class="bi bi-check-circle-fill"></i> Confirm
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function openMarkPaidModal() {
    document.getElementById('mpError').style.display = 'none';
    new bootstrap.Modal(document.getElementById('markPaidModal')).show();
}

function openApproveCancelModal() {
    document.getElementById('acError').style.display = 'none';
    new bootstrap.Modal(document.getElementById('approveCancelModal')).show();
}

async function approveCancelRequest() {
    const btn = document.getElementById('acBtn');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    const data = await ajaxPost('<?= BASE_URL ?>/api/process-cancel-request.php', {
        appointment_id: <?= $appt_id ?>
    });

    if (data.success) {
        window.location.reload();
        return;
    }

    document.getElementById('acError').textContent = data.message;
    document.getElementById('acError').style.display = 'block';
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Confirm';
}

async function doMarkPaid() {
    const btn = document.getElementById('mpBtn');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    const data = await ajaxPost('<?= BASE_URL ?>/api/mark-cash-paid.php', {
        appointment_id: <?= $appt_id ?>,
        payment_id: <?= (int) $appt['payment_id'] ?>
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
