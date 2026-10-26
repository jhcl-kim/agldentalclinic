<?php
require_once __DIR__ . '/../config/app.php';

Auth::redirect_if_logged_in();

$token = trim($_GET['token'] ?? '');
$userId = Sanitizer::int($_GET['id'] ?? 0);
$error = '';
$success = '';

if (!$token || !$userId) {
    $error = 'Invalid verification link. Please request a new one.';
} else {
    $tokenHash = hash('sha256', $token);

    $stmt = db()->prepare(
        'SELECT
            v.id,
            v.expires_at,
            u.id AS uid,
            u.is_verified,
            u.first_name
         FROM email_verifications v
         JOIN users u ON u.id = v.user_id
         WHERE v.token = ? AND v.user_id = ?'
    );
    $stmt->execute([$tokenHash, $userId]);
    $row = $stmt->fetch();

    if (!$row) {
        $error = 'This verification link is invalid or has already been used.';
    } elseif (strtotime($row['expires_at']) < time()) {
        db()->prepare('DELETE FROM email_verifications WHERE id = ?')->execute([$row['id']]);
        $error = 'This verification link has expired. Please register again.';
    } elseif ($row['is_verified']) {
        $success = 'Your email is already verified. You can log in now.';
    } else {
        db()->prepare('UPDATE users SET is_verified = 1 WHERE id = ?')->execute([$userId]);
        db()->prepare('DELETE FROM email_verifications WHERE id = ?')->execute([$row['id']]);
        $success = 'Your email has been verified successfully! You can now log in.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Email Verification - <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/auth.css" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-card" style="text-align:center;">
    <div class="auth-logo">
        <img src="" alt="put clinic logo img here" onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'bi bi-hospital-fill\' style=\'color:#fff;font-size:22px;\'></i>'">
    </div>

    <?php if ($success): ?>
    <div style="font-size:52px;margin-bottom:16px;">Success</div>
    <h2 class="auth-title">Email Verified!</h2>
    <p class="auth-sub" style="margin-bottom:20px;"><?= e($success) ?></p>
    <a href="<?= BASE_URL ?>/auth/login.php" class="btn-submit text-decoration-none" style="display:flex;">
        <i class="bi bi-box-arrow-in-right"></i> Log In Now
    </a>
    <?php else: ?>
    <div style="font-size:52px;margin-bottom:16px;">Failed</div>
    <h2 class="auth-title">Verification Failed</h2>
    <div class="alert-box error" style="text-align:left;"><?= e($error) ?></div>
    <a href="<?= BASE_URL ?>/auth/register.php" class="btn-submit text-decoration-none" style="display:flex;">
        <i class="bi bi-person-plus-fill"></i> Register Again
    </a>
    <?php endif; ?>

    <p class="auth-back" style="margin-top:20px;">
        <a href="<?= BASE_URL ?>/"><- Back to Home</a>
    </p>
</div>
</body>
</html>
