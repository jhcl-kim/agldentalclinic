<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_patient();

$appt_id = Sanitizer::int($_GET['id'] ?? 0);
if (!$appt_id) {
    redirect(BASE_URL . '/patient/appointments.php');
}

$stmt = db()->prepare(
    'SELECT a.*, s.name AS service_name, s.price, s.duration_minutes,
            p.p_status AS payment_status, p.method AS pay_method,
            p.paid_at, p.xendit_payment_id,
            r.rating, r.r_comment AS review_comment, r.created_at AS review_date,
            cb.first_name AS cancelled_by_first, cb.last_name AS cancelled_by_last,
            cb.role AS cancelled_by_role
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     LEFT JOIN reviews r ON r.appointment_id = a.id
     LEFT JOIN users cb ON cb.id = a.cancelled_by
     WHERE a.id = ? AND a.patient_id = ?'
);
$stmt->execute([$appt_id, current_user()['id']]);
$appt = $stmt->fetch();

if (!$appt) {
    redirect(BASE_URL . '/patient/appointments.php');
}

$payment_status = $appt['payment_status'] ?? 'unpaid';
$payment_method = $appt['payment_method'] ?? '';
$is_pending_online = $payment_method === 'online' && $payment_status !== 'paid' && $appt['a_status'] === 'pending';
$can_cancel = in_array($appt['a_status'], ['pending', 'confirmed'], true);

$info_rows = [
    ['Service', e($appt['service_name'])],
    ['Date', format_date($appt['appointment_date'])],
    ['Time', format_time($appt['start_time']) . ' – ' . format_time($appt['end_time'])],
    ['Duration', $appt['duration_minutes'] . ' minutes'],
    ['Status', status_badge($appt['a_status'])],
];

$page_title = 'Appointment Detail';
$active_page = 'appointments';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/patient-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <div>
            <a href="<?= BASE_URL ?>/patient/appointments.php" style="font-size:12px;color:var(--muted);text-decoration:none;">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
            <span class="topbar-title d-block">Appointment Detail</span>
        </div>
    </div>
    <div class="top-right">
        <?= status_badge($appt['a_status']) ?>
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
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="sk-card mb-4">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:16px;">
                    Appointment Info
                </div>
                <div style="display:flex;flex-direction:column;gap:12px;font-size:13px;">
                    <?php foreach ($info_rows as [$label, $value]): ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;border-bottom:1px solid var(--n50);">
                        <span style="color:var(--muted);"><?= $label ?></span>
                        <span style="font-weight:500;"><?= $value ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($appt['dentist_notes']): ?>
            <div class="sk-card mb-4">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:12px;">
                    <i class="bi bi-journal-medical me-1"></i>Dentist Notes / Prescription
                </div>
                <p style="font-size:14px;color:var(--n800);line-height:1.7;white-space:pre-wrap;">
                    <?= e($appt['dentist_notes']) ?>
                </p>
            </div>
            <?php endif; ?>

            <?php if ($appt['a_status'] === 'cancel_requested' && $appt['cancel_reason']): ?>
            <div class="alert alert-error mb-4">
                <i class="bi bi-hourglass-split"></i>
                <div>
                    <strong>Cancellation request pending</strong><br>
                    <?php if ($payment_status === 'paid' && $payment_method === 'online'): ?>
                    <span style="font-weight:400;">Waiting for admin to process the Xendit refund before final cancellation.</span><br>
                    <?php endif; ?>
                    <span style="font-weight:400;">Reason: <?= e($appt['cancel_reason']) ?></span>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($appt['a_status'] === 'cancelled' && $appt['cancel_reason']): ?>
            <div class="alert alert-error mb-4">
                <i class="bi bi-x-circle-fill"></i>
                <div>
                    <strong>Cancelled</strong>
                    <?php if ($appt['cancelled_by_first']): ?>
                    by <?= e($appt['cancelled_by_role']) ?> (<?= e($appt['cancelled_by_first'] . ' ' . $appt['cancelled_by_last']) ?>)<br>
                    <?php endif; ?>
                    <span style="font-weight:400;">Reason: <?= e($appt['cancel_reason']) ?></span>
                </div>
            </div>
            <?php endif; ?>

            <div class="d-flex gap-2 flex-wrap">
                <?php if ($is_pending_online): ?>
                <button class="btn-primary" onclick="retryPayment(<?= $appt_id ?>)">
                    <i class="bi bi-credit-card-fill"></i> Pay Now
                </button>

                <button class="btn-white" onclick="changeToCash(<?= $appt_id ?>)">
                    <i class="bi bi-arrow-left-right"></i> Change Payment Method
                </button>
                <?php endif; ?>

                <?php if ($appt['a_status'] === 'completed'): ?>
                <a href="<?= BASE_URL ?>/patient/certificate.php?id=<?= $appt_id ?>" target="_blank" class="btn-primary">
                    <i class="bi bi-file-earmark-medical-fill"></i> Download Certificate
                </a>
                <?php endif; ?>

                <?php if ($can_cancel): ?>
                <button
                    class="btn-danger"
                    onclick="openCancelModal(
                        <?= $appt_id ?>,
                        '<?= e(addslashes($appt['service_name'])) ?>',
                        '<?= format_date($appt['appointment_date']) ?>'
                    )"
                >
                    <i class="bi bi-x-circle"></i> <?= $appt['a_status'] === 'confirmed' ? 'Request Cancellation' : 'Cancel Appointment' ?>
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
                            <?= format_peso($appt['price']) ?>
                        </span>
                    </div>
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Method</span>
                        <span><?= $payment_method === 'online' ? 'Online (GCash/BDO)' : 'Cash on Clinic' ?></span>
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

            <?php if ($appt['a_status'] === 'completed'): ?>
            <div class="sk-card">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:14px;">
                    Your Review
                </div>
                <?php if ($appt['rating']): ?>
                <div class="stars" style="font-size:22px;margin-bottom:8px;">
                    <?= str_repeat('★', (int) $appt['rating']) . str_repeat('☆', 5 - (int) $appt['rating']) ?>
                </div>
                <?php if ($appt['review_comment']): ?>
                <p style="font-size:13px;color:var(--n800);font-style:italic;line-height:1.6;">
                    "<?= e($appt['review_comment']) ?>"
                </p>
                <?php endif; ?>
                <p style="font-size:11px;color:var(--muted);margin-top:8px;">
                    Reviewed on <?= format_date(substr($appt['review_date'], 0, 10)) ?>
                </p>
                <?php else: ?>
                <p style="font-size:13px;color:var(--muted);margin-bottom:14px;">
                    You haven't left a review yet.
                </p>
                <button class="btn-primary btn-sm" onclick="openReviewModal(<?= $appt_id ?>)">
                    <i class="bi bi-star-fill"></i> Leave a Review
                </button>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="changePaymentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-arrow-left-right me-2"></i>Change Payment Method
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="changePaymentError" class="alert alert-error" style="display:none;"></div>
                <p style="font-size:14px;color:var(--muted);margin-bottom:10px;">
                    This will change the payment method to <strong style="color:var(--n800);">Cash on Clinic</strong>.
                </p>
                <p style="font-size:13px;color:var(--muted);margin-bottom:0;">
                    Once confirmed, your booking will remain active and you can pay at the clinic instead of online.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn-primary btn-sm" id="changePaymentBtn" onclick="submitChangeToCash()">
                    <i class="bi bi-check-circle-fill"></i> Confirm
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="reviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Leave a Review</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="reviewError" class="alert alert-error" style="display:none;"></div>
                <div class="f-group">
                    <label class="f-label">Rating</label>
                    <div class="d-flex gap-2" id="starRow">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span
                            class="star-btn"
                            data-val="<?= $i ?>"
                            style="font-size:30px;cursor:pointer;color:#CBD8F0;transition:color .15s;"
                            onclick="setRating(<?= $i ?>)"
                        >★</span>
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" id="reviewRating" value="0">
                </div>
                <div class="f-group">
                    <label class="f-label">Comment (optional)</label>
                    <textarea id="reviewComment" class="f-textarea" placeholder="Share your experience..." rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-primary btn-sm" id="reviewSubmitBtn" onclick="submitReview()">
                    <i class="bi bi-star-fill"></i> Submit
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let reviewApptId = null;
let changePaymentApptId = null;

async function retryPayment(apptId) {
    const data = await ajaxPost('<?= BASE_URL ?>/api/retry-payment.php', {
        appointment_id: apptId
    });

    if (data.success && data.url) {
        window.location.href = data.url;
        return;
    }

    alert(data.message || 'Unable to start payment right now.');
}

function changeToCash(apptId) {
    changePaymentApptId = apptId;

    const btn = document.getElementById('changePaymentBtn');
    document.getElementById('changePaymentError').style.display = 'none';
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Confirm';

    new bootstrap.Modal(document.getElementById('changePaymentModal')).show();
}

async function submitChangeToCash() {
    const btn = document.getElementById('changePaymentBtn');
    const errEl = document.getElementById('changePaymentError');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';

    const data = await ajaxPost('<?= BASE_URL ?>/api/change-payment-method.php', {
        appointment_id: changePaymentApptId,
        payment_method: 'cash'
    });

    if (data.success) {
        window.location.reload();
        return;
    }

    errEl.textContent = data.message || 'Unable to change payment method right now.';
    errEl.style.display = 'block';
    btn.disabled = false;
    btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Confirm';
}

function openReviewModal(id) {
    reviewApptId = id;
    document.getElementById('reviewComment').value = '';
    document.getElementById('reviewError').style.display = 'none';
    setRating(0);

    new bootstrap.Modal(document.getElementById('reviewModal')).show();
}

function setRating(val) {
    document.getElementById('reviewRating').value = val;
    document.querySelectorAll('.star-btn').forEach((star) => {
        star.style.color = parseInt(star.dataset.val, 10) <= val ? '#C9973A' : '#CBD8F0';
    });
}

async function submitReview() {
    const rating = parseInt(document.getElementById('reviewRating').value, 10);
    const comment = document.getElementById('reviewComment').value.trim();
    const errEl = document.getElementById('reviewError');

    if (!rating) {
        errEl.textContent = 'Please select a star rating.';
        errEl.style.display = 'block';
        return;
    }

    const btn = document.getElementById('reviewSubmitBtn');
    btn.disabled = true;

    const data = await ajaxPost('<?= BASE_URL ?>/api/save-review.php', {
        appointment_id: reviewApptId,
        rating,
        comment
    });

    if (data.success) {
        window.location.reload();
        return;
    }

    errEl.textContent = data.message || 'Something went wrong.';
    errEl.style.display = 'block';
    btn.disabled = false;
}
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>


