<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

$patientId = Sanitizer::int($_GET['id'] ?? 0);
if (!$patientId) {
    redirect(BASE_URL . '/admin/patients.php');
}

$patientStmt = db()->prepare('SELECT * FROM users WHERE id = ? AND role = "patient"');
$patientStmt->execute([$patientId]);
$patient = $patientStmt->fetch();

if (!$patient) {
    redirect(BASE_URL . '/admin/patients.php');
}

$appointmentsStmt = db()->prepare(
    'SELECT
        a.id,
        a.appointment_date,
        a.start_time,
        a.a_status,
        s.name AS service_name,
        p.p_status,
        p.amount
     FROM appointments a
     JOIN services s ON s.id = a.service_id
     LEFT JOIN payments p ON p.appointment_id = a.id
     WHERE a.patient_id = ?
     ORDER BY a.appointment_date DESC
     LIMIT 20'
);
$appointmentsStmt->execute([$patientId]);
$appointments = $appointmentsStmt->fetchAll();

$medicalFields = [
    ['Date of Birth', $patient['date_of_birth'] ? format_date($patient['date_of_birth']) : '-'],
    ['Gender', $patient['gender'] ? ucfirst(str_replace('_', ' ', $patient['gender'])) : '-'],
    ['Blood Type', $patient['blood_type'] ?: '-'],
    ['Phone', $patient['phone'] ?: '-'],
    ['Address', $patient['address'] ?: '-'],
    ['Last Dental Visit', $patient['last_dental_visit'] ? format_date($patient['last_dental_visit']) : '-'],
    ['Allergies', $patient['allergies'] ?: '-'],
    ['Current Medications', $patient['current_medications'] ?: '-'],
    ['Medical Conditions', $patient['medical_conditions'] ?: '-'],
];

$page_title = 'Patient: ' . $patient['first_name'] . ' ' . $patient['last_name'];
$active_page = 'patients';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/admin-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <div>
            <a href="<?= BASE_URL ?>/admin/patients.php" style="font-size:12px;color:var(--muted);text-decoration:none;">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
            <span class="topbar-title d-block">Patient Record</span>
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
            <?php require ROOT_PATH . '/assets/partials/admin-account-dropdown.php'; ?>
        </div>
    </div>
</div>

<div class="page-body">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="sk-card text-center mb-4">
                <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--n800),var(--n600));border:3px solid var(--n100);margin:0 auto 12px;display:flex;align-items:center;justify-content:center;overflow:hidden;color:#fff;font-size:22px;font-weight:600;">
                    <?php if ($patient['profile_photo'] && file_exists(UPLOAD_PATH . $patient['profile_photo'])): ?>
                    <img src="<?= profile_photo_url($patient['profile_photo']) ?>" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">
                    <?php else: ?>
                    <?= e(get_initials($patient['first_name'], $patient['last_name'])) ?>
                    <?php endif; ?>
                </div>
                <div style="font-size:16px;font-weight:600;color:var(--n800);margin-bottom:4px;">
                    <?= e($patient['first_name'] . ' ' . $patient['last_name']) ?>
                </div>
                <div style="font-size:12px;color:var(--muted);margin-bottom:12px;"><?= e($patient['email']) ?></div>
                <span class="sk-badge <?= (int) $patient['is_active'] === 1 ? 'badge-completed' : 'badge-cancelled' ?>">
                    <?= (int) $patient['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                </span>
            </div>

            <div class="sk-card">
                <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.07em;margin-bottom:14px;">Medical Record</div>
                <?php foreach ($medicalFields as [$label, $value]): ?>
                <div style="display:flex;flex-direction:column;gap:2px;padding:8px 0;border-bottom:1px solid var(--n50);">
                    <span style="font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:.06em;"><?= $label ?></span>
                    <span style="font-size:13px;font-weight:500;color:var(--n800);"><?= e($value) ?></span>
                </div>
                <?php endforeach; ?>

                <?php if ($patient['emergency_name']): ?>
                <?php
                $emergencyParts = [$patient['emergency_name']];
                if ($patient['emergency_relation']) {
                    $emergencyParts[] = '(' . $patient['emergency_relation'] . ')';
                }
                if ($patient['emergency_phone']) {
                    $emergencyParts[] = '- ' . $patient['emergency_phone'];
                }
                ?>
                <div style="padding:8px 0 0;">
                    <span style="font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:.06em;display:block;margin-bottom:3px;">Emergency Contact</span>
                    <span style="font-size:13px;font-weight:500;color:var(--n800);"><?= e(implode(' ', $emergencyParts)) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="sec-header">
                <span class="sec-header-title">Appointment History</span>
            </div>

            <?php if (empty($appointments)): ?>
            <div class="empty-state sk-card">
                <i class="bi bi-calendar-x"></i>
                <p>No appointments yet.</p>
            </div>
            <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Amount</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td style="font-weight:500;"><?= e($appointment['service_name']) ?></td>
                            <td><?= format_date($appointment['appointment_date']) ?></td>
                            <td><?= status_badge($appointment['a_status']) ?></td>
                            <td><?= status_badge($appointment['p_status'] ?? 'unpaid') ?></td>
                            <td><?= format_peso($appointment['amount'] ?? 0) ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/appointment-detail.php?id=<?= $appointment['id'] ?>" class="btn-white btn-sm">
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
    </div>
</div>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
