<?php
require_once __DIR__ . '/../config/app.php';

Auth::redirect_if_logged_in();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    flash('open_modal', 'login');
    redirect(BASE_URL . '/index.php');
}

$isAjax = is_ajax();

if (!hash_equals(csrf_token(), $_POST['csrf_token'] ?? '')) {
    $message = 'Invalid request. Please refresh and try again.';

    if ($isAjax) {
        json_error($message, 403);
    }

    flash('login_error', $message);
    flash('open_modal', 'login');
    redirect(BASE_URL . '/index.php');
}

$email = Sanitizer::email($_POST['email'] ?? '');
$password = trim($_POST['user_password'] ?? '');

if (!$email || !$password) {
    $message = 'Email and password are required.';

    if ($isAjax) {
        json_error($message);
    }

    flash('login_error', $message);
    flash('open_modal', 'login');
    redirect(BASE_URL . '/index.php');
}

$lock = RateLimiter::check($email);
if ($lock['locked']) {
    if ($isAjax) {
        json_error($lock['message']);
    }

    flash('login_error', $lock['message']);
    flash('open_modal', 'login');
    redirect(BASE_URL . '/index.php');
}

$stmt = db()->prepare(
    'SELECT
        id,
        role,
        email,
        user_password,
        first_name,
        last_name,
        profile_photo,
        profile_completed,
        is_verified,
        is_active
     FROM users
     WHERE email = ?'
);
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !Auth::check_password($password, $user['user_password'] ?? '')) {
    RateLimiter::record_failure($email);
    $lock = RateLimiter::check($email);

    $message = $lock['locked']
        ? $lock['message']
        : 'Invalid email or password. Please try again.';

    if ($isAjax) {
        json_error($message);
    }

    flash('login_error', $message);
    flash('open_modal', 'login');
    redirect(BASE_URL . '/index.php');
}

if (!$user['is_verified']) {
    $message = 'Please verify your email before logging in. Check your inbox for the verification link.';

    if ($isAjax) {
        json_error($message);
    }

    flash('login_error', $message);
    flash('open_modal', 'login');
    redirect(BASE_URL . '/index.php');
}

if (!$user['is_active']) {
    $message = 'Your account has been deactivated. Please contact the clinic.';

    if ($isAjax) {
        json_error($message);
    }

    flash('login_error', $message);
    flash('open_modal', 'login');
    redirect(BASE_URL . '/index.php');
}

RateLimiter::record_success($email);
Auth::login($user);

if (!empty($_POST['remember_me'])) {
    Auth::remember($user['id']);
}

$redirect = BASE_URL . '/' . $user['role'] . '/dashboard.php';
if (!$user['profile_completed']) {
    $redirect = BASE_URL . '/' . $user['role'] . '/profile.php?first_login=1';
}

if ($isAjax) {
    json_success('Login successful.', ['redirect' => $redirect]);
}

redirect($redirect);
