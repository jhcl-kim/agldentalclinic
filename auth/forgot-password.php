<?php
require_once __DIR__ . '/../config/app.php';

Auth::redirect_if_logged_in();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $email = Sanitizer::email($_POST['email'] ?? '');

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = db()->prepare(
            'SELECT id, first_name, last_name, is_verified
             FROM users
             WHERE email = ? AND is_active = 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $user['is_verified']) {
            db()->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$user['id']]);

            $token = generate_token(64);
            $tokenHash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);

            db()->prepare(
                'INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)'
            )->execute([$user['id'], $tokenHash, $expiresAt]);

            $resetUrl = BASE_URL . '/auth/reset-password.php?token=' . urlencode($token) . '&id=' . $user['id'];

            Mailer::send(
                $email,
                $user['first_name'] . ' ' . $user['last_name'],
                'Password Reset - ' . APP_NAME,
                '<p>Hi ' . e($user['first_name']) . ',</p>
                 <p>We received a request to reset your password for your
                    <strong>' . APP_NAME . '</strong> account.</p>
                 <p style="margin:24px 0;">
                   <a href="' . $resetUrl . '" class="btn">Reset My Password</a>
                 </p>
                 <p style="font-size:13px;color:#6B7FA3;">
                   This link expires in 1 hour. If you did not request this,
                   please ignore this email - your password will not change.
                 </p>
                 <p style="font-size:12px;color:#aaa;">
                   Or copy this link:<br>' . $resetUrl . '
                 </p>'
            );
        }

        $success = 'If that email is registered, you will receive a reset link shortly. Please check your inbox.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - <?= e(APP_NAME) ?></title>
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
    <h2 class="auth-title">Forgot Password?</h2>
    <p class="auth-sub">Enter your email and we'll send you a reset link.</p>

    <?php if ($error): ?>
    <div class="alert-box error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="alert-box success"><?= e($success) ?></div>
    <p class="auth-back">
        <a href="<?= BASE_URL ?>/auth/login.php"><- Back to Log In</a>
    </p>
    <?php else: ?>
    <form method="POST">
        <?= csrf_input() ?>
        <div class="f-group">
            <label class="f-label">Email Address</label>
            <input type="email" name="email" class="f-input" placeholder="you@email.com" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <button type="submit" class="btn-submit">
            <i class="bi bi-envelope-fill"></i> Send Reset Link
        </button>
    </form>
    <p class="auth-back">
        <a href="<?= BASE_URL ?>/auth/login.php"><- Back to Log In</a>
    </p>
    <?php endif; ?>
</div>
</body>
</html>
