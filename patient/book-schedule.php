<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_patient();
Auth::require_complete_profile();

$service_id = Sanitizer::int($_GET['service_id'] ?? 0);
if (!$service_id) {
    redirect(BASE_URL . '/patient/book.php');
}

$stmt = db()->prepare('SELECT * FROM services WHERE id = ? AND is_active = 1');
$stmt->execute([$service_id]);
$service = $stmt->fetch();

if (!$service) {
    redirect(BASE_URL . '/patient/book.php');
}

$open_time = get_setting('clinic_open_time', '08:00');
$close_time = get_setting('clinic_close_time', '17:00');
$flash_error = get_flash('error');
$lunch_break = get_daily_lunch_break();

$page_title = 'Book - Pick Schedule';
$active_page = 'book';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/patient-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <div>
            <a href="<?= BASE_URL ?>/patient/book.php" style="font-size:12px;color:var(--muted);text-decoration:none;">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
            <span class="topbar-title d-block">Pick Date & Time</span>
        </div>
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
    <?php if ($flash_error): ?>
    <div class="alert alert-error mb-4">
        <i class="bi bi-exclamation-circle-fill"></i> <?= e($flash_error) ?>
    </div>
    <?php endif; ?>
    <div class="d-flex align-items-center gap-2 mb-4" style="font-size:13px;">
        <span class="sk-badge badge-completed" style="padding:6px 14px;">1 · Service</span>
        <i class="bi bi-chevron-right" style="color:var(--muted);font-size:11px;"></i>
        <span class="sk-badge badge-confirmed" style="padding:6px 14px;">2 · Date & Time</span>
        <i class="bi bi-chevron-right" style="color:var(--muted);font-size:11px;"></i>
        <span class="sk-badge" style="background:var(--off);border:1.5px solid var(--n100);color:var(--muted);padding:6px 14px;">3 · Payment</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="sk-card mb-3">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px;">
                    Selected Service
                </div>
                <div style="font-size:15px;font-weight:600;color:var(--n800);margin-bottom:4px;">
                    <?= e($service['name']) ?>
                </div>
                <div style="font-size:12px;color:var(--muted);margin-bottom:12px;">
                    <?= e($service['category']) ?>
                </div>
                <div style="display:flex;justify-content:space-between;padding-top:10px;border-top:1px solid var(--n100);">
                    <span style="font-family:var(--font-d);font-size:18px;font-weight:700;color:var(--n800);">
                        <?= $service['price'] > 0 ? format_peso($service['price']) : 'Ask us' ?>
                    </span>
                    <span style="font-size:11px;color:var(--muted);background:var(--n50);padding:3px 9px;border-radius:20px;border:1px solid var(--n100);align-self:center;">
                        <?= $service['duration_minutes'] ?>min
                    </span>
                </div>
            </div>

            <div class="sk-card">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:10px;">
                    Clinic Hours
                </div>
                <div style="font-size:13px;color:var(--n800);">
                    Mon-Fri: <?= e($open_time) ?> - <?= e($close_time) ?><br>
                    Saturday: 08:00 - 12:00<br>
                    <span style="color:var(--muted);">Sunday: Closed</span>
                    <?php if ($lunch_break): ?>
                    <br><span style="color:var(--muted);">Daily lunch break: <?= e($lunch_break['start']) ?> - <?= e($lunch_break['end']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="sk-card">
                <div class="f-group">
                    <label class="f-label">Select Date</label>
                    <input
                        type="date"
                        id="pickDate"
                        class="f-input"
                        min="<?= date('Y-m-d') ?>"
                        max="<?= date('Y-m-d', strtotime('+60 days')) ?>"
                        onchange="loadSlots()"
                    >
                    <div class="f-hint">You can book for today as long as the appointment time is at least 30 minutes from now.</div>
                </div>

                <div id="slotsWrap" style="display:none;">
                    <label class="f-label">Available Time Slots</label>
                    <div id="slotsGrid" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;"></div>
                    <p id="noSlots" style="display:none;font-size:13px;color:var(--muted);margin-top:8px;">
                        No available slots on this date. Please pick another day.
                    </p>
                </div>

                <div id="slotsLoading" style="display:none;text-align:center;padding:20px;color:var(--muted);font-size:13px;">
                    <div class="spinner-border spinner-border-sm me-2"></div> Loading slots...
                </div>

                <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--n100);">
                    <button id="nextBtn" type="button" class="btn-primary w-100" disabled aria-disabled="true" onclick="goToPayment()">
                        <i class="bi bi-arrow-right me-1"></i> Continue to Payment
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
#nextBtn:disabled {
    background: linear-gradient(180deg, #b7c4d8, #98a8c1);
    border-color: #8fa0ba;
    color: #eef3fb;
    cursor: not-allowed;
    opacity: 0.9;
    filter: saturate(0.65) blur(0.3px);
    box-shadow: none;
    transform: none;
}
</style>

<script>
let selectedSlot = null;

function updateNextButtonState() {
    const date = document.getElementById('pickDate').value;
    const nextBtn = document.getElementById('nextBtn');
    const canContinue = Boolean(date && selectedSlot);

    nextBtn.disabled = !canContinue;
    nextBtn.setAttribute('aria-disabled', canContinue ? 'false' : 'true');
}

async function loadSlots() {
    const date = document.getElementById('pickDate').value;
    if (!date) {
        selectedSlot = null;
        updateNextButtonState();
        document.getElementById('slotsWrap').style.display = 'none';
        document.getElementById('slotsLoading').style.display = 'none';
        document.getElementById('slotsGrid').innerHTML = '';
        document.getElementById('noSlots').style.display = 'none';
        return;
    }

    selectedSlot = null;
    updateNextButtonState();
    document.getElementById('slotsWrap').style.display = 'none';
    document.getElementById('slotsLoading').style.display = 'block';

    const response = await fetch(`<?= BASE_URL ?>/api/get-available-slots.php?service_id=<?= $service_id ?>&date=${date}`);
    const data = await response.json();

    document.getElementById('slotsLoading').style.display = 'none';
    document.getElementById('slotsWrap').style.display = 'block';

    const grid = document.getElementById('slotsGrid');
    const noSlots = document.getElementById('noSlots');
    grid.innerHTML = '';

    if (!data.slots || data.slots.length === 0) {
        noSlots.style.display = 'block';
        return;
    }

    noSlots.style.display = 'none';

    data.slots.forEach((slot) => {
        const button = document.createElement('button');
        button.className = 'slot-btn';
        button.textContent = slot.label;
        button.dataset.time = slot.time;
        button.onclick = () => selectSlot(slot.time, button);
        button.style.cssText = `
            padding:9px 16px;border-radius:10px;font-size:13px;font-weight:500;
            cursor:pointer;border:1.5px solid var(--n100);
            background:linear-gradient(180deg,#FAFCFF,#EDF2FB);
            color:var(--n800);transition:all .2s;font-family:var(--font-b);
        `;
        grid.appendChild(button);
    });
}

function selectSlot(time, button) {
    document.querySelectorAll('.slot-btn').forEach((slotButton) => {
        slotButton.style.background = 'linear-gradient(180deg,#FAFCFF,#EDF2FB)';
        slotButton.style.borderColor = 'var(--n100)';
        slotButton.style.color = 'var(--n800)';
    });

    button.style.background = 'linear-gradient(180deg,#2A5298,#1B3A6B)';
    button.style.borderColor = 'var(--n900)';
    button.style.color = '#fff';

    selectedSlot = time;
    updateNextButtonState();
}

function goToPayment() {
    const date = document.getElementById('pickDate').value;
    if (!date || !selectedSlot) {
        return;
    }

    window.location.href = `<?= BASE_URL ?>/patient/book-payment.php?service_id=<?= $service_id ?>&date=${date}&time=${selectedSlot}`;
}

document.addEventListener('DOMContentLoaded', () => {
    updateNextButtonState();
});
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>

