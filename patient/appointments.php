<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_patient();

$user_id = current_user()['id'];
$filters = ['all', 'pending', 'confirmed', 'cancel_requested', 'completed', 'cancelled'];
$filter = Sanitizer::enum($_GET['filter'] ?? 'all', $filters);

$status_where = $filter !== 'all' ? 'AND a.a_status = ?' : '';
$params = $filter !== 'all' ? [$user_id, $filter] : [$user_id];

$stmt = db()->prepare(
    'SELECT a.id, a.appointment_date, a.start_time, a.end_time,
            a.a_status, a.payment_method, a.cancel_reason,
            s.name AS service_name, s.price,
            p.p_status AS payment_status,
            (SELECT COUNT(*) FROM reviews r WHERE r.appointment_id = a.id) AS has_review
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     WHERE a.patient_id = ? ' . $status_where . '
     ORDER BY a.appointment_date DESC, a.start_time DESC'
);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$flash_success = get_flash('success');
$flash_error = get_flash('error');
$page_title = 'My Appointments';
$active_page = 'appointments';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/patient-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <span class="topbar-title">My Appointments</span>
    </div>
    <div class="top-right">
        <a href="<?= BASE_URL ?>/patient/book.php" class="btn-gold btn-sm">
            <i class="bi bi-calendar-plus-fill"></i> Book Now
        </a>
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
    <?php if ($flash_success): ?>
    <div class="alert alert-success" data-auto-dismiss>
        <i class="bi bi-check-circle-fill"></i> <?= e($flash_success) ?>
    </div>
    <?php endif; ?>

    <?php if ($flash_error): ?>
    <div class="alert alert-error" data-auto-dismiss>
        <i class="bi bi-exclamation-circle-fill"></i> <?= e($flash_error) ?>
    </div>
    <?php endif; ?>

    <div class="d-flex gap-2 flex-wrap mb-4">
        <?php foreach ($filters as $tab): ?>
        <?php
        $is_active = $filter === $tab;
        $tab_style = $is_active
            ? ''
            : 'background:var(--white);border:1.5px solid var(--n100);color:var(--muted);';
        ?>
        <a
            href="?filter=<?= $tab ?>"
            class="sk-badge <?= $is_active ? 'badge-confirmed' : '' ?>"
            style="padding:7px 16px;font-size:12px;cursor:pointer;<?= $tab_style ?>"
        >
            <?= ucfirst($tab) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($appointments)): ?>
    <div class="empty-state sk-card">
        <i class="bi bi-calendar-x"></i>
        <p>No <?= $filter !== 'all' ? $filter : '' ?> appointments found.</p>
        <a href="<?= BASE_URL ?>/patient/book.php" class="btn-primary">
            <i class="bi bi-calendar-plus-fill"></i> Book Now
        </a>
    </div>
    <?php else: ?>
    <?php foreach ($appointments as $appt): ?>
    <?php
    $payment_status = $appt['payment_status'] ?? 'unpaid';
    $is_pending_online = ($appt['payment_method'] ?? '') === 'online'
        && $payment_status !== 'paid'
        && $appt['a_status'] === 'pending';
    $can_cancel = in_array($appt['a_status'], ['pending', 'confirmed'], true);
    $can_review = $appt['a_status'] === 'completed' && !$appt['has_review'];
    ?>
    <div class="appt-item" style="flex-wrap:wrap;">
        <div class="appt-date-box">
            <div class="day"><?= date('d', strtotime($appt['appointment_date'])) ?></div>
            <div class="mon"><?= date('M', strtotime($appt['appointment_date'])) ?></div>
        </div>

        <div class="appt-info" style="min-width:160px;">
            <div class="appt-name"><?= e($appt['service_name']) ?></div>
            <div class="appt-meta">
                <i class="bi bi-clock me-1"></i>
                <?= format_time($appt['start_time']) ?> – <?= format_time($appt['end_time']) ?>
                &nbsp;·&nbsp;
                <?= $appt['payment_method'] === 'online' ? 'Online' : 'Cash' ?>
            </div>
            <?php if ($appt['cancel_reason']): ?>
            <div class="appt-meta" style="color:var(--danger);margin-top:3px;">
                <i class="bi bi-info-circle me-1"></i><?= e(truncate($appt['cancel_reason'], 60)) ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap ms-auto">
            <?= status_badge($appt['a_status']) ?>
            <?php if ($appt['payment_status']): ?>
            <?= status_badge($payment_status) ?>
            <?php endif; ?>
            
            <?php if ($is_pending_online): ?>
            <span class="sk-badge" style="background:var(--warning);color:var(--white);padding:6px 12px;font-size:11px;border:none;">
                <i class="bi bi-hourglass-split me-1"></i>Expires soon
            </span>
            <?php endif; ?>

            <a href="<?= BASE_URL ?>/patient/appointment-detail.php?id=<?= $appt['id'] ?>" class="btn-white btn-sm">
                <i class="bi bi-eye"></i> View
            </a>

            <?php if ($is_pending_online): ?>
            <button class="btn-primary btn-sm" onclick="retryPayment(<?= $appt['id'] ?>)">
                <i class="bi bi-credit-card-fill"></i> Pay Now
            </button>

            <button class="btn-white btn-sm" onclick="changeToCash(<?= $appt['id'] ?>)">
                <i class="bi bi-arrow-left-right"></i> Change Payment
            </button>
            <?php endif; ?>

            <?php if ($can_review): ?>
            <button
                class="btn-primary btn-sm"
                onclick="openReviewModal(<?= $appt['id'] ?>, '<?= e(addslashes($appt['service_name'])) ?>')"
            >
                <i class="bi bi-star-fill"></i> Review
            </button>
            <?php endif; ?>

            <?php if ($can_cancel): ?>
            <button
                class="btn-danger btn-sm"
                onclick="openCancelModal(
                    <?= $appt['id'] ?>,
                    '<?= e(addslashes($appt['service_name'])) ?>',
                    '<?= format_date($appt['appointment_date']) ?>'
                )"
            >
                Cancel
            </button>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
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
                <h5 class="modal-title">
                    <i class="bi bi-star-fill me-2" style="color:var(--gold);"></i>
                    Leave a Review
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p style="font-size:13px;color:var(--muted);margin-bottom:16px;">
                    How was your <strong id="reviewServiceName" style="color:var(--n800);"></strong>?
                </p>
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
                    <label class="f-label">Comment <span style="color:var(--muted);font-weight:400;">(optional)</span></label>
                    <textarea id="reviewComment" class="f-textarea" placeholder="Share your experience..." rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-primary btn-sm" id="reviewSubmitBtn" onclick="submitReview()">
                    <i class="bi bi-star-fill"></i> Submit Review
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

function openReviewModal(apptId, serviceName) {
    reviewApptId = apptId;
    document.getElementById('reviewServiceName').textContent = serviceName;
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
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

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
    btn.innerHTML = '<i class="bi bi-star-fill"></i> Submit Review';
}
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>

