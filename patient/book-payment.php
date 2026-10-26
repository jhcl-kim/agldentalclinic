<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_patient();
Auth::require_complete_profile();

$service_id = Sanitizer::int($_GET['service_id'] ?? 0);
$date = Sanitizer::date($_GET['date'] ?? '');
$time = Sanitizer::time($_GET['time'] ?? '');
$user_id = current_user()['id'];

if (!$service_id || !$date || !$time) {
    redirect(BASE_URL . '/patient/book.php');
}

if (strtotime($date) < strtotime('today')) {
    redirect(BASE_URL . '/patient/book.php');
}

if (!can_book_appointment_time($date, $time)) {
    flash('error', 'Please choose a time that is at least 30 minutes from now.');
    redirect(BASE_URL . '/patient/book-schedule.php?service_id=' . $service_id);
}

$existing_booking = db()->prepare(
    'SELECT a.id, a.a_status, COALESCE(p.p_status, "unpaid") AS payment_status
     FROM appointments a
     LEFT JOIN payments p ON p.appointment_id = a.id
     WHERE a.patient_id = ?
       AND a.service_id = ?
       AND a.appointment_date = ?
       AND a.start_time = ?
       AND a.a_status <> "cancelled"
     ORDER BY a.id DESC
     LIMIT 1'
);
$existing_booking->execute([$user_id, $service_id, $date, $time]);

if ($existing_booking->fetch()) {
    redirect(BASE_URL . '/patient/dashboard.php');
}

$service_stmt = db()->prepare('SELECT * FROM services WHERE id = ? AND is_active = 1');
$service_stmt->execute([$service_id]);
$service = $service_stmt->fetch();

if (!$service) {
    redirect(BASE_URL . '/patient/book.php');
}

$end_time = end_time($time, $service['duration_minutes']);
$error = '';
$payment_retry_url = '';

if (is_within_daily_lunch_break($time, $end_time)) {
    flash('error', 'This time falls within the clinic lunch break. Please choose another slot.');
    redirect(BASE_URL . '/patient/book-schedule.php?service_id=' . $service_id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $method = Sanitizer::enum($_POST['payment_method'] ?? '', ['online', 'cash']);

    if (!$method) {
        $error = 'Please select a payment method.';
    } else {
        $transaction_started = false;
        $transaction_committed = false;
        $appointment_id = 0;

        try {
            db()->beginTransaction();
            $transaction_started = true;

            $conflict_stmt = db()->prepare(
                'SELECT id, patient_id, a_status, payment_method
                 FROM appointments
                 WHERE appointment_date = ?
                   AND a_status NOT IN ("cancelled")
                   AND (
                     (start_time <= ? AND end_time > ?)
                     OR (start_time < ? AND end_time >= ?)
                     OR (start_time >= ? AND end_time <= ?)
                   )
                 FOR UPDATE'
            );
            $conflict_stmt->execute([$date, $time, $time, $end_time, $end_time, $time, $end_time]);
            $conflicts = $conflict_stmt->fetchAll();

            // If there's a conflict with a pending online appointment, cancel it
            foreach ($conflicts as $conflict) {
                if ($conflict['a_status'] === 'pending' && $conflict['payment_method'] === 'online') {
                    // Get appointment details for notification
                    $appt_detail_stmt = db()->prepare(
                        'SELECT a.appointment_date, a.start_time, u.email, u.first_name, u.last_name, s.name AS service_name, s.price
                         FROM appointments a
                         JOIN users u ON u.id = a.patient_id
                         JOIN services s ON s.id = a.service_id
                         WHERE a.id = ?'
                    );
                    $appt_detail_stmt->execute([$conflict['id']]);
                    $appt_detail = $appt_detail_stmt->fetch();

                    db()->prepare(
                        'UPDATE appointments
                         SET a_status = "cancelled", cancel_reason = ?
                         WHERE id = ?'
                    )->execute(['this schedule is not available anymore. Please book again', $conflict['id']]);

                    if ($appt_detail) {
                        $cancelled_patient = [
                            'id' => $conflict['patient_id'],
                            'email' => $appt_detail['email'],
                            'first_name' => $appt_detail['first_name'],
                            'last_name' => $appt_detail['last_name'],
                        ];
                        $cancelled_appointment = [
                            'appointment_date' => $appt_detail['appointment_date'],
                            'start_time' => $appt_detail['start_time'],
                        ];
                        $cancelled_service = [
                            'name' => $appt_detail['service_name'],
                            'price' => $appt_detail['price'],
                        ];
                        Notifier::auto_cancel_pending_online_slot_taken($cancelled_patient, $cancelled_appointment, $cancelled_service);
                    }
                } else {
                    // Other conflicts (confirmed or cash pending) still block the booking
                    db()->rollBack();
                    $transaction_started = false;
                    $error = 'Sorry, this slot was just taken. Please go back and choose another time.';
                    break;
                }
            }

            if (!$error) {
                db()->prepare(
                    'INSERT INTO appointments (
                        patient_id, service_id, appointment_date, start_time, end_time,
                        a_status, payment_method
                    ) VALUES (?, ?, ?, ?, ?, "pending", ?)'
                )->execute([$user_id, $service_id, $date, $time, $end_time, $method]);
                $appointment_id = (int) db()->lastInsertId();

                db()->prepare(
                    'INSERT INTO payments (appointment_id, amount, method, p_status)
                     VALUES (?, ?, ?, "unpaid")'
                )->execute([$appointment_id, $service['price'], $method]);

                db()->commit();
                $transaction_started = false;
                $transaction_committed = true;

                $patient = current_user();
                $appointment_row = [
                    'appointment_date' => $date,
                    'start_time' => $time,
                    'payment_method' => $method,
                ];
                $patient_info = [
                    'id' => $user_id,
                    'email' => $patient['email'],
                    'first_name' => $patient['first_name'],
                    'last_name' => $patient['last_name'],
                ];

                Notifier::booking_created($appointment_row, $patient_info, $service);

                if ($method === 'online') {
                    $amount = (int) round((float) $service['price']);
                    $description = 'AGL Dental - ' . $service['name'] . ' on ' . format_date($date);
                    $link = xendit_create_link($amount, $description, $appointment_id);

                    if (empty($link['url']) || empty($link['link_id'])) {
                        throw new RuntimeException('Xendit did not return a valid payment link.');
                    }

                    db()->prepare(
                        'UPDATE payments
                         SET xendit_link_id = ?
                         WHERE appointment_id = ?'
                    )->execute([$link['link_id'], $appointment_id]);

                    redirect($link['url']);
                }

                redirect(BASE_URL . '/patient/book-confirm.php?appointment_id=' . $appointment_id . '&status=cash');
            }
        } catch (Throwable $e) {
            if ($transaction_started && db()->inTransaction()) {
                db()->rollBack();
            }

            if (IS_LOCAL) {
                error_log('Booking error: ' . $e->getMessage());
            }

            if ($transaction_committed && $method === 'online' && $appointment_id > 0) {
                $payment_retry_url = BASE_URL . '/patient/appointment-detail.php?id=' . $appointment_id;
                $error = 'Your appointment was saved, but online payment could not be started: ' . $e->getMessage();
            } else {
                $error = 'Something went wrong. Please try again.';
            }
        }
    }
}

$page_title = 'Book - Payment';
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
            <a
                href="<?= BASE_URL ?>/patient/book-schedule.php?service_id=<?= $service_id ?>"
                style="font-size:12px;color:var(--muted);text-decoration:none;"
            >
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
            <span class="topbar-title d-block">Payment</span>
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
    <div class="d-flex align-items-center gap-2 mb-4" style="font-size:13px;">
        <span class="sk-badge badge-completed" style="padding:6px 14px;">1 · Service</span>
        <i class="bi bi-chevron-right" style="color:var(--muted);font-size:11px;"></i>
        <span class="sk-badge badge-completed" style="padding:6px 14px;">2 · Schedule</span>
        <i class="bi bi-chevron-right" style="color:var(--muted);font-size:11px;"></i>
        <span class="sk-badge badge-confirmed" style="padding:6px 14px;">3 · Payment</span>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error mb-4">
        <i class="bi bi-exclamation-circle-fill"></i> <?= e($error) ?>
        <?php if ($payment_retry_url): ?>
        <div style="margin-top:10px;">
            <a href="<?= e($payment_retry_url) ?>" class="btn-white btn-sm">View Saved Booking</a>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="row g-4 justify-content-center">
        <div class="col-lg-6">
            <div class="sk-card mb-4">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:14px;">
                    Booking Summary
                </div>
                <div style="display:flex;flex-direction:column;gap:10px;font-size:13px;">
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Service</span>
                        <span style="font-weight:600;color:var(--n800);"><?= e($service['name']) ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Date</span>
                        <span style="font-weight:600;color:var(--n800);"><?= format_date($date) ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;">
                        <span style="color:var(--muted);">Time</span>
                        <span style="font-weight:600;color:var(--n800);">
                            <?= format_time($time) ?> – <?= format_time($end_time) ?>
                        </span>
                    </div>
                    <div style="display:flex;justify-content:space-between;padding-top:10px;border-top:1.5px solid var(--n100);margin-top:4px;">
                        <span style="font-weight:600;color:var(--n800);">Total Amount</span>
                        <span style="font-family:var(--font-d);font-size:20px;font-weight:700;color:var(--n800);">
                            <?= format_peso($service['price']) ?>
                        </span>
                    </div>
                </div>
            </div>

            <form method="POST" id="paymentForm">
                <?= csrf_input() ?>
                <div class="sk-card">
                    <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:16px;">
                        Select Payment Method
                    </div>

                    <label class="payment-option" style="display:flex;align-items:center;gap:14px;padding:16px;border:1.5px solid var(--n100);border-radius:var(--r-md);cursor:pointer;margin-bottom:10px;transition:all .2s;">
                        <input type="radio" name="payment_method" value="online" style="display:none;" onchange="selectPayment('online')">
                        <div style="width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,#1a73e8,#0d47a1);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-phone-fill" style="color:#fff;font-size:18px;"></i>
                        </div>
                        <div style="flex:1;">
                            <div style="font-size:14px;font-weight:600;color:var(--n800);">Pay Online</div>
                            <div style="font-size:12px;color:var(--muted);">GCash or BDO Bank Transfer - Full payment required</div>
                        </div>
                        <span class="pay-check" style="width:20px;height:20px;border-radius:50%;border:2px solid var(--n100);flex-shrink:0;display:flex;align-items:center;justify-content:center;"></span>
                    </label>

                    <label class="payment-option" style="display:flex;align-items:center;gap:14px;padding:16px;border:1.5px solid var(--n100);border-radius:var(--r-md);cursor:pointer;transition:all .2s;">
                        <input type="radio" name="payment_method" value="cash" style="display:none;" onchange="selectPayment('cash')">
                        <div style="width:42px;height:42px;border-radius:11px;background:linear-gradient(135deg,#2e7d32,#1b5e20);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="bi bi-cash-coin" style="color:#fff;font-size:18px;"></i>
                        </div>
                        <div style="flex:1;">
                            <div style="font-size:14px;font-weight:600;color:var(--n800);">Cash on Clinic</div>
                            <div style="font-size:12px;color:var(--muted);">Pay when you arrive - Admin will confirm after payment</div>
                        </div>
                        <span class="pay-check" style="width:20px;height:20px;border-radius:50%;border:2px solid var(--n100);flex-shrink:0;display:flex;align-items:center;justify-content:center;"></span>
                    </label>

                    <div style="margin-top:20px;">
                        <button type="submit" id="confirmBtn" class="btn-gold w-100" disabled>
                            <i class="bi bi-check-circle-fill"></i> Confirm Booking
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function selectPayment(method) {
    document.querySelectorAll('.payment-option').forEach((option) => {
        const radio = option.querySelector('input[type=radio]');
        const check = option.querySelector('.pay-check');
        const selected = radio.value === method;

        option.style.borderColor = selected ? 'var(--n600)' : 'var(--n100)';
        option.style.background = selected
            ? 'linear-gradient(160deg,#EBF0FA,#D4E2F4)'
            : 'linear-gradient(160deg,#FAFCFF,#EDF2FB)';

        check.style.background = selected ? 'var(--n600)' : 'transparent';
        check.style.borderColor = selected ? 'var(--n600)' : 'var(--n100)';
        check.innerHTML = selected
            ? '<i class="bi bi-check" style="color:#fff;font-size:11px;"></i>'
            : '';

        if (selected) {
            radio.checked = true;
        }
    });

    const confirmBtn = document.getElementById('confirmBtn');
    confirmBtn.disabled = false;
    confirmBtn.innerHTML = method === 'online'
        ? '<i class="bi bi-phone-fill"></i> Pay Online via GCash / BDO'
        : '<i class="bi bi-check-circle-fill"></i> Confirm Booking - Pay on Arrival';
}

document.getElementById('paymentForm').addEventListener('submit', () => {
    const btn = document.getElementById('confirmBtn');

    if (btn.disabled) {
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';
});
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>

