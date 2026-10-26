<?php
require_once __DIR__ . '/../config/app.php';

function popup_respond(string $type, string $payload): void
{
    $isSuccess = $type === 'google_auth_success';
    $data = json_encode([
        'type' => $type,
        $isSuccess ? 'redirect' : 'message' => $payload,
    ]);

    echo '<!DOCTYPE html><html><body>
    <script>
        if (window.opener && !window.opener.closed) {
            window.opener.postMessage(' . $data . ', "*");
            window.close();
        } else {
            window.location.href = ' . ($isSuccess
                ? json_encode($payload)
                : json_encode(BASE_URL . '/index.php')) . ';
        }
    </script>
    </body></html>';
    exit;
}

$code = $_GET['code'] ?? '';
$state = $_GET['state'] ?? '';
$error = $_GET['error'] ?? '';

if ($error) {
    popup_respond('google_auth_error', 'Google sign-in was cancelled.');
}

if (!$code || !hash_equals($_SESSION['google_oauth_state'] ?? '', $state)) {
    popup_respond('google_auth_error', 'Invalid request. Please try again.');
}

unset($_SESSION['google_oauth_state']);

$tokenData = google_exchange_code($code);
if (empty($tokenData['access_token'])) {
    popup_respond('google_auth_error', 'Failed to connect with Google. Please try again.');
}

$googleUser = google_get_user($tokenData['access_token']);
if (empty($googleUser['email'])) {
    popup_respond('google_auth_error', 'Could not get your Google account info. Please try again.');
}

$googleId = $googleUser['sub'] ?? '';
$email = strtolower(trim($googleUser['email'] ?? ''));
$firstName = $googleUser['given_name'] ?? '';
$lastName = $googleUser['family_name'] ?? '';

$stmt = db()->prepare(
    'SELECT
        id,
        role,
        email,
        first_name,
        last_name,
        profile_photo,
        profile_completed,
        is_verified,
        is_active,
        google_id
     FROM users
     WHERE google_id = ? OR email = ?
     LIMIT 1'
);
$stmt->execute([$googleId, $email]);
$user = $stmt->fetch();

if ($user) {
    if (!$user['is_active']) {
        popup_respond('google_auth_error', 'Your account has been deactivated. Please contact the clinic.');
    }

    if (!$user['google_id']) {
        db()->prepare(
            'UPDATE users SET google_id = ?, is_verified = 1 WHERE id = ?'
        )->execute([$googleId, $user['id']]);
    }

    if (!$user['is_verified']) {
        db()->prepare('UPDATE users SET is_verified = 1 WHERE id = ?')
            ->execute([$user['id']]);
    }
} else {
    try {
        db()->prepare(
            'INSERT INTO users
             (role, email, google_id, first_name, last_name, is_verified, is_active, profile_completed)
             VALUES ("patient", ?, ?, ?, ?, 1, 1, 0)'
        )->execute([$email, $googleId, $firstName, $lastName]);

        $newId = (int) db()->lastInsertId();

        $stmt = db()->prepare(
            'SELECT
                id,
                role,
                email,
                first_name,
                last_name,
                profile_photo,
                profile_completed,
                is_verified,
                is_active
             FROM users
             WHERE id = ?'
        );
        $stmt->execute([$newId]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        if (IS_LOCAL) {
            error_log('Google OAuth register error: ' . $e->getMessage());
        }

        popup_respond('google_auth_error', 'Something went wrong. Please try again.');
    }
}

Auth::login($user);

$redirect = BASE_URL . '/' . $user['role'] . '/dashboard.php';
if (!$user['profile_completed']) {
    $redirect = BASE_URL . '/' . $user['role'] . '/profile.php?first_login=1';
}

popup_respond('google_auth_success', $redirect);
