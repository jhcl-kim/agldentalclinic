<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_patient();

$userId = current_user()['id'];
$firstLogin = isset($_GET['first_login']);
$error = '';
$success = '';

$stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $passwordChanged = false;

    $data = [
        'first_name' => Sanitizer::text($_POST['first_name'] ?? ''),
        'last_name' => Sanitizer::text($_POST['last_name'] ?? ''),
        'phone' => Sanitizer::phone($_POST['phone'] ?? ''),
        'gender' => Sanitizer::enum($_POST['gender'] ?? '', ['male', 'female', 'prefer_not_to_say']),
        'date_of_birth' => Sanitizer::date($_POST['date_of_birth'] ?? ''),
        'address' => Sanitizer::textarea($_POST['address'] ?? ''),
        'emergency_name' => Sanitizer::text($_POST['emergency_name'] ?? ''),
        'emergency_phone' => Sanitizer::phone($_POST['emergency_phone'] ?? ''),
        'emergency_relation' => Sanitizer::text($_POST['emergency_relation'] ?? ''),
        'blood_type' => Sanitizer::enum($_POST['blood_type'] ?? '', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown']),
        'allergies' => Sanitizer::textarea($_POST['allergies'] ?? ''),
        'current_medications' => Sanitizer::textarea($_POST['current_medications'] ?? ''),
        'medical_conditions' => Sanitizer::textarea($_POST['medical_conditions'] ?? ''),
        'last_dental_visit' => Sanitizer::date($_POST['last_dental_visit'] ?? ''),
    ];

    if (!$data['first_name'] || !$data['last_name']) {
        $error = 'First and last name are required.';
    }
    else {
        if (!empty($_FILES['profile_photo']['name'])) {
            $file = $_FILES['profile_photo'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                $error = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'Profile photo is too large. Maximum allowed is ' . PROFILE_PHOTO_MAX_SIZE_LABEL . '.'
                    : 'Failed to upload profile photo. Please try again.';
            }
            elseif (!in_array($ext, $allowed, true)) {
                $error = 'Profile photo must be JPG, PNG, or WebP.';
            }
            elseif (($file['size'] ?? 0) > PROFILE_PHOTO_MAX_SIZE_BYTES) {
                $error = 'Profile photo must be under ' . PROFILE_PHOTO_MAX_SIZE_LABEL . '.';
            }
            else {
                $filename = 'patient_' . $userId . '_' . time() . '.' . $ext;

                if (!is_dir(UPLOAD_PATH)) {
                    mkdir(UPLOAD_PATH, 0755, true);
                }

                if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH . $filename)) {
                    if ($user['profile_photo'] && file_exists(UPLOAD_PATH . $user['profile_photo'])) {
                        unlink(UPLOAD_PATH . $user['profile_photo']);
                    }

                    $data['profile_photo'] = $filename;
                }
            }
        }

        if (!$error && !empty($_POST['new_password'])) {
            $newPassword = trim($_POST['new_password']);
            $confirmPassword = trim($_POST['confirm_password'] ?? '');

            if (strlen($newPassword) < 8) {
                $error = 'Password must be at least 8 characters.';
            }
            elseif ($newPassword !== $confirmPassword) {
                $error = 'Passwords do not match.';
            }
            else {
                $data['user_password'] = Auth::hash_password($newPassword);
                $passwordChanged = true;
            }
        }

        if (!$error) {
            $data['profile_completed'] = 1;
            $setClause = implode(', ', array_map(fn($key) => "$key = ?", array_keys($data)));

            db()->prepare("UPDATE users SET $setClause WHERE id = ?")
                ->execute([...array_values($data), $userId]);

            if ($passwordChanged) {
                Notifier::password_changed([
                    'id' => $userId,
                    'email' => $user['email'],
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                ]);
            }

            Auth::refresh();
            $success = 'Profile updated successfully!';

            if ($firstLogin) {
                redirect(BASE_URL . '/patient/dashboard.php');
            }

            $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
        }
    }
}

$page_title = 'My Profile';
$active_page = 'profile';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/patient-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <span class="topbar-title"><?= $firstLogin ? 'Complete Your Profile' : 'My Profile' ?></span>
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
    <?php if ($firstLogin): ?>
    <div class="alert alert-info mb-4">
        <i class="bi bi-info-circle-fill"></i>
        Welcome! Please complete your profile before booking your first appointment.
    </div>
    <?php endif; ?>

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

    <form method="POST" enctype="multipart/form-data">
        <?= csrf_input() ?>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="sk-card text-center mb-4">
                    <div id="avatarPreview" style="width:80px; height:80px; border-radius:50%; background:linear-gradient(135deg,var(--n800),var(--n600)); border:3px solid var(--n100); margin:0 auto 12px; display:flex; align-items:center; justify-content:center; overflow:hidden; color:#fff; font-size:24px; font-weight:600;">
                        <?php if ($user['profile_photo'] && file_exists(UPLOAD_PATH . $user['profile_photo'])): ?>
                        <img src="<?= profile_photo_url($user['profile_photo']) ?>" style="width:100%; height:100%; object-fit:cover; border-radius:50%;">
                        <?php else: ?>
                        <?= e(get_initials($user['first_name'], $user['last_name'])) ?>
                        <?php endif; ?>
                    </div>
                    <div style="font-size:13px; font-weight:600; color:var(--n800); margin-bottom:4px;">
                        <?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?>
                    </div>
                    <div style="font-size:11px; color:var(--muted); margin-bottom:14px;">
                        <?= e($user['email']) ?>
                    </div>
                    <label class="btn-white btn-sm" style="cursor:pointer; display:inline-flex;">
                        <i class="bi bi-camera"></i> Change Photo
                        <input type="file" name="profile_photo" accept="image/*" style="display:none;" onchange="previewPhoto(this)">
                    </label>
                    <div style="font-size:10px; color:var(--muted); margin-top:6px;">JPG, PNG, WebP · Max <?= e(PROFILE_PHOTO_MAX_SIZE_LABEL) ?></div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="sk-card mb-4">
                    <div style="font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:.08em; margin-bottom:16px;">Personal Information</div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">First Name *</label>
                                <input type="text" name="first_name" class="f-input" value="<?= e($user['first_name'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Last Name *</label>
                                <input type="text" name="last_name" class="f-input" value="<?= e($user['last_name'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Gender</label>
                                <select name="gender" class="f-select">
                                    <option value="">Select...</option>
                                    <?php foreach (['male' => 'Male', 'female' => 'Female', 'prefer_not_to_say' => 'Prefer not to say'] as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= ($user['gender'] ?? '') === $value ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Date of Birth</label>
                                <input type="date" name="date_of_birth" class="f-input" value="<?= e($user['date_of_birth'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Phone Number</label>
                                <input type="tel" name="phone" class="f-input" placeholder="+63 9XX XXX XXXX" value="<?= e($user['phone'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="f-group">
                                <label class="f-label">Address</label>
                                <textarea name="address" class="f-textarea" rows="2" placeholder="Street, Barangay, City, Province"><?= e($user['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sk-card mb-4">
                    <div style="font-size:11px; color:var(--muted); text-transform:uppercase; letter-spacing:.08em; margin-bottom:16px;">Emergency Contact</div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Name</label>
                                <input type="text" name="emergency_name" class="f-input" value="<?= e($user['emergency_name'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Phone</label>
                                <input type="tel" name="emergency_phone" class="f-input" value="<?= e($user['emergency_phone'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Relationship</label>
                                <input type="text" name="emergency_relation" class="f-input" placeholder="e.g. Mother, Spouse" value="<?= e($user['emergency_relation'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sk-card mb-4">
                    <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:4px;">Dental / Medical Record</div>
                    <p style="font-size:12px;color:var(--muted);margin-bottom:16px;">
                        This information helps your dentist provide safe and appropriate care.
                    </p>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Blood Type</label>
                                <select name="blood_type" class="f-select">
                                    <option value="">Select...</option>
                                    <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown'] as $bloodType): ?>
                                    <option value="<?= $bloodType ?>" <?= ($user['blood_type'] ?? '') === $bloodType ? 'selected' : '' ?>><?= $bloodType ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Last Dental Visit</label>
                                <input type="date" name="last_dental_visit" class="f-input" value="<?= e($user['last_dental_visit'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="f-group">
                                <label class="f-label">Known Allergies</label>
                                <textarea name="allergies" class="f-textarea" rows="2" placeholder="e.g. Penicillin, Latex, Anesthesia..."><?= e($user['allergies'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="f-group">
                                <label class="f-label">Current Medications</label>
                                <textarea name="current_medications" class="f-textarea" rows="2" placeholder="List any medications you are currently taking..."><?= e($user['current_medications'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="f-group">
                                <label class="f-label">Medical Conditions</label>
                                <textarea name="medical_conditions" class="f-textarea" rows="2" placeholder="e.g. Diabetes, Hypertension, Heart condition..."><?= e($user['medical_conditions'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="sk-card mb-4">
                    <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:6px;">Change Password</div>
                    <p style="font-size:12px;color:var(--muted);margin-bottom:16px;">
                        Leave this blank if you want to keep your current password. If you signed in with Google, you can set a password here.
                    </p>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">New Password</label>
                                <input type="password" name="new_password" class="f-input" placeholder="Min. 8 characters" minlength="8">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Confirm Password</label>
                                <input type="password" name="confirm_password" class="f-input" placeholder="Repeat password">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn-primary">
                        <i class="bi bi-check-circle-fill"></i>
                        <?= $firstLogin ? 'Save & Continue' : 'Save Changes' ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function previewPhoto(input) {
    if (!input.files || !input.files[0]) {
        return;
    }

    const reader = new FileReader();
    reader.onload = (event) => {
        document.getElementById('avatarPreview').innerHTML =
            `<img src="${event.target.result}" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">`;
    };
    reader.readAsDataURL(input.files[0]);
}
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>

