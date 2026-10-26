<?php
// ============================================================
//  DENTIST — Appointment Detail
//  Full view of appointment including patient medical record.
//  Dentist can add/edit notes, mark appointment as completed,
//  and cancel if needed.
// ============================================================
require_once __DIR__ . '/../config/app.php';
Auth::require_dentist();
Auth::require_complete_profile();

$appt_id = Sanitizer::int($_GET['id'] ?? 0);
if (!$appt_id) redirect(BASE_URL . '/dentist/dashboard.php');

$stmt = db()->prepare(
    'SELECT a.*, s.name AS service_name, s.price, s.duration_minutes,
            u.id AS patient_id, u.first_name, u.last_name, u.email,
            u.profile_photo, u.date_of_birth, u.gender, u.phone,
            u.address, u.blood_type, u.allergies,
            u.current_medications, u.medical_conditions, u.last_dental_visit,
            u.emergency_name, u.emergency_phone, u.emergency_relation,
            p.p_status AS payment_status, p.amount AS paid_amount
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     JOIN users u ON u.id = a.patient_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     WHERE a.id = ?'
);
$stmt->execute([$appt_id]);
$appt = $stmt->fetch();

if (!$appt) redirect(BASE_URL . '/dentist/dashboard.php');

$error   = '';
$success = '';

// Handle notes/status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $action = Sanitizer::text($_POST['action'] ?? '');

    if ($action === 'save_notes') {
        $notes = Sanitizer::textarea($_POST['dentist_notes'] ?? '');
        db()->prepare(
            'UPDATE appointments SET dentist_notes = ? WHERE id = ?'
        )->execute([$notes, $appt_id]);
        $success = 'Notes saved successfully.';
        $appt['dentist_notes'] = $notes;

    } elseif ($action === 'mark_completed') {
        if ($appt['a_status'] !== 'confirmed') {
            $error = 'Only confirmed appointments can be marked as completed.';
        } else {
            db()->prepare(
                'UPDATE appointments
                 SET a_status = "completed",
                     certificate_issued = 1,
                     updated_at = NOW()
                 WHERE id = ?'
            )->execute([$appt_id]);
            $appt['a_status'] = 'completed';
            $appt['certificate_issued'] = 1;
            $success = 'Appointment marked as completed.';
        }
    }
}

$page_title  = 'Appointment Detail';
$active_page = 'dashboard';
require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/dentist-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <div>
            <a href="javascript:history.back()"
               style="font-size:12px;color:var(--muted);text-decoration:none;">
               <i class="bi bi-arrow-left me-1"></i>Back
            </a>
            <span class="topbar-title d-block">Appointment Detail</span>
        </div>
    </div>
    <div class="top-right">
        <?= status_badge($appt['a_status']) ?>
        <a href="<?= BASE_URL ?>/dentist/notifications.php" class="topbar-notif <?= $active === 'notifications' ? 'active' : '' ?>" style="margin:0; display:flex; flex-direction: row; justify-content: flex-start;">
            <i class="bi bi-bell-fill" style="font-size:25px;"></i>
            <?php if ($unread_notifications > 0): ?>
            <span id="sidebarNotifBadge" class="sidebar-notif-badge" data-count="<?= $unread_notifications ?>" style="margin:0; align-self:flex-start;"></span>
            <?php endif; ?>
        </a>
        <div class="topbar-right">
            <?php require ROOT_PATH . '/assets/partials/dentist-account-dropdown.php'; ?>
        </div>
    </div>
</div>

<div class="page-body">

    <?php if ($error): ?>
    <div class="alert alert-error mb-4">
        <i class="bi bi-exclamation-circle-fill"></i> <?= e($error) ?>
    </div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert alert-success mb-4" data-auto-dismiss>
        <i class="bi bi-check-circle-fill"></i> <?= e($success) ?>
    </div>
    <?php endif; ?>

    <div class="row g-4">

        <!-- Left: Appointment + Notes -->
        <div class="col-lg-7">

            <!-- Appointment info -->
            <div class="sk-card mb-4">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;
                            letter-spacing:.07em;margin-bottom:14px;">Appointment Info</div>
                <div style="display:flex;flex-direction:column;gap:10px;font-size:13px;">
                    <?php
                    $rows = [
                        ['Service',  e($appt['service_name'])],
                        ['Date',     format_date($appt['appointment_date'])],
                        ['Time',     format_time($appt['start_time']) . ' – ' . format_time($appt['end_time'])],
                        ['Duration', $appt['duration_minutes'] . ' minutes'],
                        ['Payment',  ($appt['payment_method'] === 'online' ? 'Online' : 'Cash') . ' · ' . ucfirst($appt['payment_status'] ?? 'unpaid')],
                        ['Amount',   format_peso($appt['paid_amount'] ?? $appt['price'])],
                    ];
                    foreach ($rows as [$label, $val]):
                    ?>
                    <div style="display:flex;justify-content:space-between;
                                padding-bottom:8px;border-bottom:1px solid var(--n50);">
                        <span style="color:var(--muted);"><?= $label ?></span>
                        <span style="font-weight:500;"><?= $val ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Notes form -->
            <div class="sk-card mb-4">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;
                            letter-spacing:.07em;margin-bottom:14px;">
                    <i class="bi bi-journal-medical me-1"></i>
                    Clinical Notes / Prescription
                </div>
                <?php if ($appt['a_status'] === 'cancelled'): ?>
                <div class="alert alert-warning" style="margin-bottom:0;">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    This appointment was cancelled. Notes cannot be edited.
                </div>
                <?php else: ?>
                <form method="POST">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="save_notes">
                    <div class="f-group">
                        <textarea name="dentist_notes" class="f-textarea" rows="6"
                                  placeholder="Add prescription, post-treatment instructions, observations, follow-up notes…"><?= e($appt['dentist_notes'] ?? '') ?></textarea>
                        <div class="f-hint">
                            Visible to the patient in their appointment detail and medical certificate.
                        </div>
                    </div>
                    <div class="d-flex gap-2 justify-content-between align-items-center flex-wrap">
                        <button type="submit" class="btn-primary">
                            <i class="bi bi-floppy-fill"></i> Save Notes
                        </button>
                        <?php if ($appt['a_status'] === 'confirmed'): ?>
                        <form method="POST" style="display:inline;"
                              onsubmit="return confirm('Mark this appointment as completed?')">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="mark_completed">
                            <button type="submit" class="btn-gold">
                                <i class="bi bi-check-circle-fill"></i> Mark as Completed
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </form>
                <?php endif; ?>
            </div>

            <!-- Cancel action -->
            <?php if (in_array($appt['a_status'], ['pending','confirmed'])): ?>
            <div class="d-flex justify-content-end">
                <button class="btn-danger"
                        onclick="openCancelModal(
                            <?= $appt_id ?>,
                            '<?= e(addslashes($appt['service_name'])) ?>',
                            '<?= format_date($appt['appointment_date']) ?>'
                        )">
                    <i class="bi bi-x-circle"></i> Cancel Appointment
                </button>
            </div>
            <?php endif; ?>

        </div>

        <!-- Right: Patient record -->
        <div class="col-lg-5">

            <!-- Patient header -->
            <div class="sk-card mb-4">
                <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                    <div class="avatar" style="width:48px;height:48px;font-size:16px;flex-shrink:0;">
                        <?php if ($appt['profile_photo']): ?>
                        <img src="<?= profile_photo_url($appt['profile_photo']) ?>"
                             style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">
                        <?php else: ?>
                        <?= get_initials($appt['first_name'], $appt['last_name']) ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div style="font-size:16px;font-weight:600;color:var(--n800);">
                            <?= e($appt['first_name'] . ' ' . $appt['last_name']) ?>
                        </div>
                        <div style="font-size:12px;color:var(--muted);"><?= e($appt['email']) ?></div>
                        <?php if ($appt['phone']): ?>
                        <div style="font-size:12px;color:var(--muted);"><?= e($appt['phone']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick medical flags -->
                <?php if ($appt['blood_type'] || $appt['allergies'] || $appt['medical_conditions']): ?>
                <div style="background:#FEF6E4;border:1px solid #E8C87A;border-radius:var(--r-sm);
                            padding:10px 12px;font-size:12px;color:#8A5A10;">
                    <div style="font-weight:600;margin-bottom:4px;">⚠️ Medical Alerts</div>
                    <?php if ($appt['blood_type']): ?>
                    <div>Blood type: <strong><?= e($appt['blood_type']) ?></strong></div>
                    <?php endif; ?>
                    <?php if ($appt['allergies']): ?>
                    <div>Allergies: <?= e($appt['allergies']) ?></div>
                    <?php endif; ?>
                    <?php if ($appt['medical_conditions']): ?>
                    <div>Conditions: <?= e($appt['medical_conditions']) ?></div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Full medical record -->
            <div class="sk-card">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;
                            letter-spacing:.07em;margin-bottom:14px;">Medical Record</div>
                <div style="display:flex;flex-direction:column;gap:10px;font-size:13px;">
                    <?php
                    $medical = [
                        ['Date of Birth',        $appt['date_of_birth']       ? format_date($appt['date_of_birth']) : '—'],
                        ['Gender',               $appt['gender']              ? ucfirst(str_replace('_',' ',$appt['gender'])) : '—'],
                        ['Blood Type',           $appt['blood_type']          ?: '—'],
                        ['Last Dental Visit',    $appt['last_dental_visit']   ? format_date($appt['last_dental_visit']) : '—'],
                        ['Allergies',            $appt['allergies']           ?: '—'],
                        ['Current Medications',  $appt['current_medications'] ?: '—'],
                        ['Medical Conditions',   $appt['medical_conditions']  ?: '—'],
                    ];
                    foreach ($medical as [$label, $val]):
                    ?>
                    <div style="display:flex;flex-direction:column;gap:2px;
                                padding-bottom:8px;border-bottom:1px solid var(--n50);">
                        <span style="font-size:10px;color:var(--muted);text-transform:uppercase;
                                     letter-spacing:.06em;"><?= $label ?></span>
                        <span style="font-weight:500;color:var(--n800);"><?= e($val) ?></span>
                    </div>
                    <?php endforeach; ?>

                    <?php if ($appt['emergency_name']): ?>
                    <div style="padding-bottom:0;">
                        <span style="font-size:10px;color:var(--muted);text-transform:uppercase;
                                     letter-spacing:.06em;display:block;margin-bottom:2px;">
                            Emergency Contact
                        </span>
                        <span style="font-weight:500;color:var(--n800);">
                            <?= e($appt['emergency_name']) ?>
                            <?= $appt['emergency_relation'] ? '(' . e($appt['emergency_relation']) . ')' : '' ?>
                            <?= $appt['emergency_phone'] ? ' · ' . e($appt['emergency_phone']) : '' ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
