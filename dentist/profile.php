<?php
// ============================================================
//  DENTIST PROFILE
//  Dentist can edit their own profile details.
//  On first login (profile_completed = 0), they are
//  redirected here before accessing any other page.
// ============================================================
require_once __DIR__ . '/../config/app.php';
Auth::require_dentist();

$user_id     = current_user()['id'];
$first_login = isset($_GET['first_login']);
$error       = '';
$success     = '';

$stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $passwordChanged = false;

    $data = [
        'first_name'         => Sanitizer::text($_POST['first_name']         ?? ''),
        'last_name'          => Sanitizer::text($_POST['last_name']          ?? ''),
        'phone'              => Sanitizer::phone($_POST['phone']             ?? ''),
        'gender'             => Sanitizer::enum($_POST['gender'] ?? '', ['male','female','prefer_not_to_say']),
        'date_of_birth'      => Sanitizer::date($_POST['date_of_birth']      ?? ''),
        'address'            => Sanitizer::textarea($_POST['address']        ?? ''),
        'emergency_name'     => Sanitizer::text($_POST['emergency_name']     ?? ''),
        'emergency_phone'    => Sanitizer::phone($_POST['emergency_phone']   ?? ''),
        'emergency_relation' => Sanitizer::text($_POST['emergency_relation'] ?? ''),
        'bio'               => Sanitizer::textarea($_POST['bio']            ?? ''),
        'specializations'   => Sanitizer::text($_POST['specializations']     ?? ''),
        'years_practice'    => is_numeric($_POST['years_practice'] ?? '') ? (int)$_POST['years_practice'] : null,
    ];

    if (!$data['first_name'] || !$data['last_name']) {
        $error = 'First and last name are required.';
    } else {
        // Handle profile photo upload
        if (!empty($_FILES['profile_photo']['name'])) {
            $file    = $_FILES['profile_photo'];
            $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp'];
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                $error = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                    ? 'Profile photo is too large. Maximum allowed is ' . PROFILE_PHOTO_MAX_SIZE_LABEL . '.'
                    : 'Failed to upload profile photo. Please try again.';
            } elseif (!in_array($ext, $allowed, true)) {
                $error = 'Profile photo must be JPG, PNG, or WebP.';
            } elseif (($file['size'] ?? 0) > PROFILE_PHOTO_MAX_SIZE_BYTES) {
                $error = 'Profile photo must be under ' . PROFILE_PHOTO_MAX_SIZE_LABEL . '.';
            } else {
                $filename = 'dentist_' . $user_id . '_' . time() . '.' . $ext;
                if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);
                if (move_uploaded_file($file['tmp_name'], UPLOAD_PATH . $filename)) {
                    if ($user['profile_photo'] && file_exists(UPLOAD_PATH . $user['profile_photo'])) {
                        unlink(UPLOAD_PATH . $user['profile_photo']);
                    }
                    $data['profile_photo'] = $filename;
                }
            }
        }

        if (!$error) {
            // Handle password change (optional)
            if (!empty($_POST['new_password'])) {
                $new_pass  = trim($_POST['new_password']);
                $conf_pass = trim($_POST['confirm_password'] ?? '');
                if (strlen($new_pass) < 8) {
                    $error = 'New password must be at least 8 characters.';
                } elseif ($new_pass !== $conf_pass) {
                    $error = 'Passwords do not match.';
                } else {
                    $data['user_password'] = Auth::hash_password($new_pass);
                    $passwordChanged = true;
                }
            }

            if (!$error) {
                $data['profile_completed'] = 1;
                $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
                db()->prepare("UPDATE users SET $set WHERE id = ?")
                    ->execute([...array_values($data), $user_id]);

                if ($passwordChanged) {
                    Notifier::password_changed([
                        'id' => $user_id,
                        'email' => $user['email'],
                        'first_name' => $data['first_name'],
                        'last_name' => $data['last_name'],
                    ]);
                }

                Auth::refresh();
                $success = 'Profile updated successfully!';
                if ($first_login) redirect(BASE_URL . '/dentist/dashboard.php');

                $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
            }
        }
    }
}

$page_title  = 'My Profile';
$active_page = 'profile';
require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/dentist-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <span class="topbar-title">
            <?= $first_login ? 'Complete Your Profile' : 'My Profile' ?>
        </span>
    </div>
    <div class="top-right">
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

    <?php if ($first_login): ?>
    <div class="alert alert-info mb-4">
        <i class="bi bi-info-circle-fill"></i>
        Welcome, Doctor! Please complete your profile before accessing appointments.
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

            <!-- Photo -->
            <div class="col-lg-3">
                <div class="sk-card text-center">
                    <div style="width:80px;height:80px;border-radius:50%;
                                background:linear-gradient(135deg,var(--n800),var(--n600));
                                border:3px solid var(--n100);margin:0 auto 12px;
                                display:flex;align-items:center;justify-content:center;
                                overflow:hidden;color:#fff;font-size:24px;font-weight:600;"
                         id="avatarPreview">
                        <?php if ($user['profile_photo'] && file_exists(UPLOAD_PATH . $user['profile_photo'])): ?>
                        <img src="<?= profile_photo_url($user['profile_photo']) ?>"
                             style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">
                        <?php else: ?>
                        <?= e(get_initials($user['first_name'], $user['last_name'])) ?>
                        <?php endif; ?>
                    </div>
                    <div style="font-size:13px;font-weight:600;color:var(--n800);margin-bottom:4px;">
                        Dr. <?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?>
                    </div>
                    <div style="font-size:11px;color:var(--muted);margin-bottom:14px;">
                        <?= e($user['email']) ?>
                    </div>
                    <label class="btn-white btn-sm" style="cursor:pointer;display:inline-flex;">
                        <i class="bi bi-camera"></i> Change Photo
                        <input type="file" name="profile_photo" accept="image/*"
                               style="display:none;" onchange="previewPhoto(this)">
                    </label>
                    <div style="font-size:10px;color:var(--muted);margin-top:6px;">JPG, PNG, WebP · Max <?= e(PROFILE_PHOTO_MAX_SIZE_LABEL) ?></div>
                </div>
            </div>

            <!-- Fields -->
            <div class="col-lg-9">
                <!-- Personal -->
                <div class="sk-card mb-4">
                    <div style="font-size:11px;color:var(--muted);text-transform:uppercase;
                                letter-spacing:.08em;margin-bottom:16px;">Personal Information</div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">First Name *</label>
                                <input type="text" name="first_name" class="f-input"
                                       value="<?= e($user['first_name'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Last Name *</label>
                                <input type="text" name="last_name" class="f-input"
                                       value="<?= e($user['last_name'] ?? '') ?>" required>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Gender</label>
                                <select name="gender" class="f-select">
                                    <option value="">Select…</option>
                                    <?php foreach (['male'=>'Male','female'=>'Female','prefer_not_to_say'=>'Prefer not to say'] as $v=>$l): ?>
                                    <option value="<?= $v ?>" <?= ($user['gender'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Date of Birth</label>
                                <input type="date" name="date_of_birth" class="f-input"
                                       value="<?= e($user['date_of_birth'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Phone</label>
                                <input type="tel" name="phone" class="f-input"
                                       value="<?= e($user['phone'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="f-group">
                                <label class="f-label">Address</label>
                                <textarea name="address" class="f-textarea" rows="2"><?= e($user['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Emergency contact -->
                <div class="sk-card mb-4">
                    <div style="font-size:11px;color:var(--muted);text-transform:uppercase;
                                letter-spacing:.08em;margin-bottom:16px;">Emergency Contact</div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Name</label>
                                <input type="text" name="emergency_name" class="f-input"
                                       value="<?= e($user['emergency_name'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Phone</label>
                                <input type="tel" name="emergency_phone" class="f-input"
                                       value="<?= e($user['emergency_phone'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Relationship</label>
                                <input type="text" name="emergency_relation" class="f-input"
                                       placeholder="e.g. Spouse, Parent"
                                       value="<?= e($user['emergency_relation'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Professional Information -->
                <div class="sk-card mb-4">
                    <div style="font-size:11px;color:var(--muted);text-transform:uppercase;
                                letter-spacing:.08em;margin-bottom:16px;">Professional Information</div>
                    <div style="font-size:12px;color:var(--muted);margin-bottom:16px;">
                        This information is displayed in the public About section on the homepage.
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <div class="f-group">
                                <label class="f-label">Years of Practice</label>
                                <input type="number" name="years_practice" class="f-input"
                                       value="<?= e($user['years_practice'] ?? '') ?>"
                                       placeholder="e.g. 10" min="0" max="70">
                            </div>
                        </div>
                        <div class="col-sm-8">
                            <div class="f-group">
                                <label class="f-label">Specializations</label>
                                <input type="text" name="specializations" class="f-input"
                                       value="<?= e($user['specializations'] ?? '') ?>"
                                       placeholder="e.g. General Dentistry, Orthodontics, Oral Surgery">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="f-group">
                                <label class="f-label">Biography</label>
                                <textarea name="bio" class="f-textarea" rows="4"
                                          placeholder="Tell your patients about yourself, your background, and your approach to dental care..."><?= e($user['bio'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Change password -->
                <div class="sk-card mb-4">
                    <div style="font-size:11px;color:var(--muted);text-transform:uppercase;
                                letter-spacing:.08em;margin-bottom:6px;">Change Password</div>
                    <p style="font-size:12px;color:var(--muted);margin-bottom:16px;">
                        Leave blank to keep your current password.
                    </p>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">New Password</label>
                                <input type="password" name="new_password" class="f-input"
                                       placeholder="Min. 8 characters" minlength="8"
                                       autocomplete="new-password">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="f-group">
                                <label class="f-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="f-input"
                                       placeholder="Repeat password"
                                       autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn-primary">
                        <i class="bi bi-check-circle-fill"></i>
                        <?= $first_login ? 'Save & Continue' : 'Save Changes' ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function previewPhoto(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('avatarPreview').innerHTML =
            `<img src="${e.target.result}" style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">`;
    };
    reader.readAsDataURL(input.files[0]);
}
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
