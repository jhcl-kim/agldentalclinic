<?php
require_once __DIR__ . '/../config/app.php';

Auth::redirect_if_logged_in();

$token = trim($_GET['token'] ?? '');
$userId = Sanitizer::int($_GET['id'] ?? 0);
$error = '';
$success = '';
$isValid = false;

if ($token && $userId) {
    $tokenHash = hash('sha256', $token);
    $stmt = db()->prepare(
        'SELECT id, expires_at, used
         FROM password_resets
         WHERE token = ? AND user_id = ?'
    );
    $stmt->execute([$tokenHash, $userId]);
    $reset = $stmt->fetch();

    if (!$reset) {
        $error = 'This reset link is invalid or has already been used.';
    } elseif ($reset['used']) {
        $error = 'This reset link has already been used. Please request a new one.';
    } elseif (strtotime($reset['expires_at']) < time()) {
        $error = 'This reset link has expired. Please request a new one.';
    } else {
        $isValid = true;
    }
} else {
    $error = 'Invalid reset link.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isValid) {
    csrf_verify();

    $password = trim($_POST['user_password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
        $isValid = true;
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
        $isValid = true;
    } else {
        try {
            db()->beginTransaction();

            db()->prepare(
                'UPDATE users SET user_password = ? WHERE id = ?'
            )->execute([Auth::hash_password($password), $userId]);

            db()->prepare(
                'UPDATE password_resets SET used = 1 WHERE token = ?'
            )->execute([$tokenHash]);

            db()->prepare(
                'UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?'
            )->execute([$userId]);

            db()->commit();

            $success = 'Your password has been reset successfully! You can now log in.';
            $isValid = false;
        } catch (PDOException $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }

            if (IS_LOCAL) {
                error_log('Reset password error: ' . $e->getMessage());
            }

            $error = 'Something went wrong. Please try again.';
            $isValid = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password - <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/auth.css" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-card">
    <div class="auth-logo">
        <img src="" alt="put clinic logo img here" onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'bi bi-hospital-fill\' style=\'color:#fff;font-size:22px;\'></i>'">
    </div>
    <h2 class="auth-title">Reset Password</h2>

    <?php if ($success): ?>
    <div class="alert-box success"><?= e($success) ?></div>
    <a href="<?= BASE_URL ?>/auth/login.php" class="btn-submit text-decoration-none" style="display:flex;">
        <i class="bi bi-box-arrow-in-right"></i> Log In Now
    </a>

    <?php elseif ($error && !$isValid): ?>
    <div class="alert-box error"><?= e($error) ?></div>
    <a href="<?= BASE_URL ?>/auth/forgot-password.php" class="btn-submit text-decoration-none" style="display:flex;">
        <i class="bi bi-arrow-repeat"></i> Request New Reset Link
    </a>

    <?php elseif ($isValid): ?>
    <p class="auth-sub">Choose a strong new password for your account.</p>
    <?php if ($error): ?>
    <div class="alert-box error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="POST" action="<?= BASE_URL ?>/auth/reset-password.php?token=<?= urlencode($token) ?>&id=<?= $userId ?>">
        <?= csrf_input() ?>
        <div class="f-group">
            <label class="f-label">New Password</label>
            <input type="password" name="user_password" class="f-input" placeholder="Min. 8 characters" required minlength="8" autocomplete="new-password">
        </div>
        <div class="f-group">
            <label class="f-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="f-input" placeholder="Repeat password" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn-submit">
            <i class="bi bi-shield-lock-fill"></i> Reset Password
        </button>
    </form>
    <?php endif; ?>

    <p class="auth-back" style="margin-top:20px;">
        <a href="<?= BASE_URL ?>/"><- Back to Home</a>
    </p>
</div>
</body>
</html>
