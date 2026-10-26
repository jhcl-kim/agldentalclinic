<?php
class Auth
{
    public static function login(array $user): void
    {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'role' => $user['role'],
            'email' => $user['email'],
            'first_name' => $user['first_name'] ?? '',
            'last_name' => $user['last_name'] ?? '',
            'profile_photo' => $user['profile_photo'] ?? '',
            'profile_completed' => (bool) $user['profile_completed'],
        ];

        $_SESSION['last_activity'] = time();
    }

    public static function refresh(): void
    {
        if (!isset($_SESSION['user']['id'])) {
            return;
        }

        $stmt = db()->prepare(
            'SELECT id, role, email, first_name, last_name, profile_photo, profile_completed
             FROM users
             WHERE id = ? AND is_active = 1'
        );
        $stmt->execute([$_SESSION['user']['id']]);
        $user = $stmt->fetch();

        if ($user) {
            self::login($user);
            return;
        }

        self::logout();
    }

    public static function logout(): void
    {
        if (isset($_SESSION['user']['id'])) {
            $stmt = db()->prepare('UPDATE users SET remember_token = NULL WHERE id = ?');
            $stmt->execute([$_SESSION['user']['id']]);
        }

        self::clear_remember_cookie();
        session_unset();
        session_destroy();
    }

    public static function remember(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);

        $stmt = db()->prepare('UPDATE users SET remember_token = ? WHERE id = ?');
        $stmt->execute([$hash, $userId]);

        setcookie('remember_token', $token, [
            'expires' => time() + 30 * 24 * 60 * 60,
            'path' => '/',
            'secure' => !IS_LOCAL,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function login_via_remember_token(): bool
    {
        if (!isset($_COOKIE['remember_token'])) {
            return false;
        }

        $token = $_COOKIE['remember_token'];
        $hash = hash('sha256', $token);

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
             WHERE remember_token = ? AND is_active = 1'
        );
        $stmt->execute([$hash]);
        $user = $stmt->fetch();

        if (!$user || !$user['is_verified']) {
            self::clear_remember_cookie();
            return false;
        }

        self::login($user);
        return true;
    }

    public static function clear_remember_cookie(): void
    {
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
    }

    public static function require_login(): void
    {
        if (!is_logged_in()) {
            flash('error', 'Please log in to continue.');
            redirect(BASE_URL . '/auth/login.php');
        }
    }

    public static function require_role(string|array $roles): void
    {
        self::require_login();

        $allowedRoles = (array) $roles;
        if (!in_array(current_role(), $allowedRoles, true)) {
            http_response_code(403);
            self::redirect_to_dashboard();
        }
    }

    public static function require_patient(): void
    {
        self::require_role('patient');
    }

    public static function require_dentist(): void
    {
        self::require_role('dentist');
    }

    public static function require_admin(): void
    {
        self::require_role('admin');
    }

    public static function redirect_to_dashboard(): void
    {
        $role = current_role();
        $map = [
            'admin' => BASE_URL . '/admin/dashboard.php',
            'dentist' => BASE_URL . '/dentist/dashboard.php',
            'patient' => BASE_URL . '/patient/dashboard.php',
        ];

        redirect($map[$role] ?? BASE_URL . '/auth/login.php');
    }

    public static function redirect_if_logged_in(): void
    {
        if (is_logged_in()) {
            self::redirect_to_dashboard();
        }
    }

    public static function check_password(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    public static function hash_password(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function require_complete_profile(): void
    {
        if (is_logged_in() && !($_SESSION['user']['profile_completed'] ?? false)) {
            $role = current_role();
            redirect(BASE_URL . '/' . $role . '/profile.php?first_login=1');
        }
    }
}
