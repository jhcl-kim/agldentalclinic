<?php

define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/config/env.php';
require_once ROOT_PATH . '/config/db.php';
require_once ROOT_PATH . '/config/mail.php';
require_once ROOT_PATH . '/config/xendit.php';
require_once ROOT_PATH . '/config/google.php';

require_once ROOT_PATH . '/core/Helpers.php';
require_once ROOT_PATH . '/core/Sanitizer.php';
require_once ROOT_PATH . '/core/CSRF.php';
require_once ROOT_PATH . '/core/Auth.php';
require_once ROOT_PATH . '/core/RateLimiter.php';
require_once ROOT_PATH . '/core/Mailer.php';
require_once ROOT_PATH . '/core/Notifier.php';
require_once ROOT_PATH . '/core/Cleanup.php';
require_once ROOT_PATH . '/core/ReminderChecker.php';

define('APP_NAME', 'AGL Dental Point Clinic');
define('APP_TAGLINE', 'Your smile, our priority');
define('APP_VERSION', '1.0.0');
define('UPLOAD_PATH', ROOT_PATH . '/assets/img/uploads/');
define('UPLOAD_URL', BASE_URL . '/assets/img/uploads/');
define('PROFILE_PHOTO_MAX_SIZE_BYTES', 20 * 1024 * 1024);
define('PROFILE_PHOTO_MAX_SIZE_LABEL', '20MB');

date_default_timezone_set('Asia/Manila');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !IS_LOCAL,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('SESSION_TIMEOUT', 30 * 60);

$last_activity = $_SESSION['last_activity'] ?? null;
if ($last_activity !== null && (time() - $last_activity) > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    session_start();
    $_SESSION['flash_error'] = 'Your session has expired. Please log in again.';
    redirect(BASE_URL . '/auth/login.php');
}

$_SESSION['last_activity'] = time();

if (!is_logged_in() && isset($_COOKIE['remember_token'])) {
    Auth::login_via_remember_token();
}

Cleanup::run();
ReminderChecker::run();

if (!IS_LOCAL && (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on')) {
    $redirect_url = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    header('Location: ' . $redirect_url, true, 301);
    exit;
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (!IS_LOCAL) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
