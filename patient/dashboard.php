<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_patient();
Auth::require_complete_profile();

$user = current_user();
$user_id = $user['id'];

$upcoming_stmt = db()->prepare(
    'SELECT a.id, 
    a.appointment_date, 
    a.start_time, 
    a.a_status, 
    a.payment_method, 
    s.name AS service_name, 
    s.price, 
    p.p_status AS payment_status 
    FROM appointments a 
    JOIN services s ON s.id = a.service_id 
    LEFT JOIN payments p ON p.appointment_id = a.id 
    WHERE a.patient_id = ? 
    AND a.a_status IN ("pending","confirmed") 
    AND a.appointment_date >= CURDATE() 
    ORDER BY a.appointment_date ASC, a.start_time ASC 
    LIMIT 5'
);
$upcoming_stmt->execute([$user_id]);
$upcoming_appointments = $upcoming_stmt->fetchAll();

$stats_stmt = db()->prepare(
    'SELECT 
    COUNT(*) AS total, 
    SUM(a_status = "completed") AS completed, 
    SUM(a_status IN ("pending","confirmed")) AS active 
    FROM appointments 
    WHERE patient_id = ?'
);
$stats_stmt->execute([$user_id]);
$stats = $stats_stmt->fetch();

$review_prompt_stmt = db()->prepare(
    'SELECT a.id, 
    a.appointment_date, 
    s.name AS service_name 
    FROM appointments a 
    JOIN services s ON s.id = a.service_id 
    WHERE a.patient_id = ? 
    AND a.a_status = "completed" 
    AND NOT EXISTS (
        SELECT 1 
        FROM reviews r 
        WHERE r.appointment_id = a.id
    ) 
    ORDER BY a.appointment_date DESC 
    LIMIT 1'
);
$review_prompt_stmt->execute([$user_id]);
$review_prompt = $review_prompt_stmt->fetch();

$flash_success = get_flash('success');
$flash_error = get_flash('error');
$greeting = date('H') < 12 ? 'morning' : (date('H') < 18 ? 'afternoon' : 'evening');

$page_title = 'Dashboard';
$active_page = 'dashboard';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/patient-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <span class="topbar-title">Dashboard</span>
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

    <div class="sk-card-navy mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <h2 style="font-size:22px; color:#fff; margin-bottom:4px;">
                    Good <?= $greeting ?>, <?= e($user['first_name'] ?? 'there') ?>!
                </h2>
                <p style="font-size:13px; color:rgba(255,255,255,.65);">
                    Welcome to your AGL Dental patient portal.
                </p>
            </div>
            <a href="<?= BASE_URL ?>/patient/book.php" class="btn-gold">
                <i class="bi bi-calendar-plus-fill"></i> Book Appointment
            </a>
        </div>
    </div>

    <?php if ($review_prompt): ?>
    <div class="alert alert-warning mb-4">
        <i class="bi bi-star-fill"></i>
        <div>
            How was your <strong><?= e($review_prompt['service_name']) ?></strong> on
            <?= format_date($review_prompt['appointment_date']) ?>?
            <a href="#" onclick="openReviewModal(<?= $review_prompt['id'] ?>);return false;" style="color:var(--warning); font-weight:600; margin-left:6px;">Leave a review -></a>
        </div>
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Total Bookings</div>
                <div class="stat-val"><?= (int) $stats['total'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Completed</div>
                <div class="stat-val"><?= (int) $stats['completed'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Active</div>
                <div class="stat-val"><?= (int) $stats['active'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Need Review</div>
                <div class="stat-val"><?= $review_prompt ? '1' : '0' ?></div>
                <div class="stat-sub" style="color:var(--gold);">
                    <?= $review_prompt ? 'Pending your feedback' : 'All reviewed' ?>
                </div>
            </div>
        </div>
    </div>

    <div class="sec-header">
        <span class="sec-header-title">Upcoming Appointments</span>
        <a href="<?= BASE_URL ?>/patient/appointments.php" class="btn-white btn-sm">
            View All <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <?php if (empty($upcoming_appointments)): ?>
    <div class="empty-state sk-card">
        <i class="bi bi-calendar-x"></i>
        <p>No upcoming appointments.</p>
        <a href="<?= BASE_URL ?>/patient/book.php" class="btn-primary">
            <i class="bi bi-calendar-plus-fill"></i> Book Now
        </a>
    </div>
    <?php else: ?>
    <?php foreach ($upcoming_appointments as $appointment): ?>
    <div class="appt-item">
        <div class="appt-date-box">
            <div class="day"><?= date('d', strtotime($appointment['appointment_date'])) ?></div>
            <div class="mon"><?= date('M', strtotime($appointment['appointment_date'])) ?></div>
        </div>
        <div class="appt-info">
            <div class="appt-name"><?= e($appointment['service_name']) ?></div>
            <div class="appt-meta">
                <i class="bi bi-clock me-1"></i><?= format_time($appointment['start_time']) ?>
                &nbsp;·&nbsp;
                <?= $appointment['payment_method'] === 'online' ? 'Online' : 'Cash' ?>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <?= status_badge($appointment['a_status']) ?>
            <?php if ($appointment['payment_status']): ?>
            <?= status_badge($appointment['payment_status']) ?>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/patient/appointment-detail.php?id=<?= $appointment['id'] ?>" class="btn-white btn-sm">View</a>
            <?php if ($appointment['a_status'] === 'pending'): ?>
            <button
                class="btn-danger btn-sm"
                onclick="openCancelModal(
                    <?= $appointment['id'] ?>,
                    '<?= e(addslashes($appointment['service_name'])) ?>',
                    '<?= format_date($appointment['appointment_date']) ?>'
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
                        <span class="star-btn" data-val="<?= $i ?>" style="font-size:28px;cursor:pointer;color:#CBD8F0;transition:color .15s;" onclick="setRating(<?= $i ?>)">★</span>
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

function openReviewModal(apptId) {
    reviewApptId = apptId;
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
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Submitting...';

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

