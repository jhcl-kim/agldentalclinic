<?php
require_once __DIR__ . '/../config/app.php';

Auth::redirect_if_logged_in();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    flash('open_modal', 'register');
    redirect(BASE_URL . '/index.php');
}

$isAjax = is_ajax();

// [SECURITY] CSRF Protection - Validate CSRF token with timing-safe comparison
if (!hash_equals(csrf_token(), $_POST['csrf_token'] ?? '')) {
    $message = 'Invalid request. Please refresh and try again.';

    if ($isAjax) {
        json_error($message, 403);
    }

    flash('register_error', $message);
    flash('open_modal', 'register');
    redirect(BASE_URL . '/index.php');
}

// [SECURITY] Input Sanitization - Clean and trim user inputs
$firstName = Sanitizer::text($_POST['first_name'] ?? '');
$lastName = Sanitizer::text($_POST['last_name'] ?? '');
$email = Sanitizer::email($_POST['email'] ?? '');
$password = trim($_POST['user_password'] ?? '');
$confirmPassword = trim($_POST['confirm_password'] ?? '');

$errors = [];

if (!$firstName) {
    $errors[] = 'First name is required.';
}

if (!$lastName) {
    $errors[] = 'Last name is required.';
}

// [SECURITY] Email Validation - Verify email format
if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'A valid email address is required.';
}

// [SECURITY] Password Requirements - Minimum 8 characters, matching confirmation
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
} elseif (!preg_match('/[A-Z]/', $password)) {
    $errors[] = 'Password must contain at least one capital letter (A-Z).';
} elseif (!preg_match('/[a-z]/', $password)) {
    $errors[] = 'Password must contain at least one lowercase letter (a-z).';
} elseif (!preg_match('/\d/', $password)) {
    $errors[] = 'Password must contain at least one number (0-9).';
} elseif (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $password)) {
    $errors[] = 'Password must contain at least one special character (!@#$%^&*()_+-=[]{};\':"\\|,.<>/?).';
}

if ($password !== $confirmPassword) {
    $errors[] = 'Passwords do not match.';
}

if (empty($errors)) {
    // [SECURITY] Duplicate Email Check - Prevent duplicate registrations
    $stmt = db()->prepare('SELECT id, is_verified FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $existingUser = $stmt->fetch();

    if ($existingUser) {
        $errors[] = $existingUser['is_verified']
            ? 'This email is already registered. Please log in instead.'
            : 'This email is registered but not yet verified. Please check your inbox.';
    }
}

if (!empty($errors)) {
    $message = implode(' ', $errors);

    if ($isAjax) {
        json_error($message);
    }

    flash('register_error', $message);
    flash('open_modal', 'register');
    redirect(BASE_URL . '/index.php');
}

try {
    $token = generate_token(64);
    $tokenHash = hash('sha256', $token);
    $expiresAt = date('Y-m-d H:i:s', time() + 3600);

    // [SECURITY] Database Transactions - Ensure data consistency with rollback on error
    db()->beginTransaction();

    // [SECURITY] Password Hashing - Use Auth::hash_password() before storing
    db()->prepare(
        'INSERT INTO users
         (role, email, user_password, first_name, last_name, is_verified, is_active)
         VALUES ("patient", ?, ?, ?, ?, 0, 1)'
    )->execute([
        $email,
        Auth::hash_password($password),
        $firstName,
        $lastName,
    ]);

    $userId = (int) db()->lastInsertId();

    // [SECURITY] Email Verification - Token-based verification with SHA-256 hashing, 1-hour expiration
    db()->prepare(
        'INSERT INTO email_verifications (user_id, token, expires_at) VALUES (?, ?, ?)'
    )->execute([$userId, $tokenHash, $expiresAt]);

    db()->commit();

    $verifyUrl = BASE_URL . '/auth/verify-email.php?token=' . urlencode($token) . '&id=' . $userId;

    Mailer::send(
        $email,
        "$firstName $lastName",
        'Verify Your Email - ' . APP_NAME,
        '<p>Hi ' . e($firstName) . ',</p>
         <p>Thank you for registering at <strong>' . APP_NAME . '</strong>!
            Please verify your email address to activate your account.</p>
         <p style="margin:24px 0;">
           <a href="' . $verifyUrl . '" class="btn">Verify My Email</a>
         </p>
         <p style="font-size:13px;color:#6B7FA3;">
           This link expires in 1 hour. If you did not register, you can safely ignore this email.
         </p>
         <p style="font-size:12px;color:#aaa;">
           Or copy this link into your browser:<br>' . $verifyUrl . '
         </p>'
    );

    $message = 'Account created! Please check your email to verify your account before logging in.';

    if ($isAjax) {
        json_success($message);
    }

    flash('register_success', $message);
    redirect(BASE_URL . '/index.php');
} catch (PDOException $e) {
    // [SECURITY] Exception Handling - Safely catch database errors without exposing details
    if (db()->inTransaction()) {
        db()->rollBack();
    }

    if (IS_LOCAL) {
        error_log('Register error: ' . $e->getMessage());
    }

    $message = 'Something went wrong. Please try again.';

    if ($isAjax) {
        json_error($message, 500);
    }

    flash('register_error', $message);
    flash('open_modal', 'register');
    redirect(BASE_URL . '/index.php');
}
