<?php
class RateLimiter
{
    public const MAX_ATTEMPTS_SOFT = 5;
    public const MAX_ATTEMPTS_HARD = 10;
    public const LOCK_SOFT_MINUTES = 15;
    public const LOCK_HARD_MINUTES = 60;
    public const WINDOW_MINUTES = 30;

    public static function record_failure(string $email): void
    {
        $ip = get_ip();

        db()->prepare(
            'INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, 0)'
        )->execute([$email, $ip]);

        $user = self::get_user($email);
        if (!$user) {
            return;
        }

        $newCount = ($user['failed_attempts'] ?? 0) + 1;
        $lockedUntil = null;

        if ($newCount >= self::MAX_ATTEMPTS_HARD) {
            $lockedUntil = date('Y-m-d H:i:s', time() + self::LOCK_HARD_MINUTES * 60);
        } elseif ($newCount >= self::MAX_ATTEMPTS_SOFT) {
            $lockedUntil = date('Y-m-d H:i:s', time() + self::LOCK_SOFT_MINUTES * 60);
        }

        db()->prepare(
            'UPDATE users SET failed_attempts = ?, locked_until = ? WHERE email = ?'
        )->execute([$newCount, $lockedUntil, $email]);

        if ($newCount === self::MAX_ATTEMPTS_SOFT) {
            Notifier::send_account_locked_email($user, self::LOCK_SOFT_MINUTES);
        }
    }

    public static function record_success(string $email): void
    {
        $ip = get_ip();

        db()->prepare(
            'INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, 1)'
        )->execute([$email, $ip]);

        db()->prepare(
            'UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE email = ?'
        )->execute([$email]);
    }

    public static function check(string $email): array
    {
        $user = self::get_user($email);
        if (!$user) {
            return ['locked' => false, 'minutes_remaining' => 0, 'message' => ''];
        }

        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $remaining = (int) ceil((strtotime($user['locked_until']) - time()) / 60);

            return [
                'locked' => true,
                'minutes_remaining' => $remaining,
                'message' => "Too many failed attempts. Account locked for {$remaining} more minute(s).",
            ];
        }

        return ['locked' => false, 'minutes_remaining' => 0, 'message' => ''];
    }

    private static function count_failures(string $email): int
    {
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60);
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = ? AND success = 0 AND attempted_at > ?'
        );
        $stmt->execute([$email, $since]);

        return (int) $stmt->fetchColumn();
    }

    private static function get_user(string $email): ?array
    {
        $stmt = db()->prepare(
            'SELECT id, email, failed_attempts, locked_until, first_name, last_name
             FROM users
             WHERE email = ?'
        );
        $stmt->execute([$email]);

        return $stmt->fetch() ?: null;
    }

    public static function clean_old_attempts(): void
    {
        db()->prepare(
            'DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 7 DAY)'
        )->execute();
    }
}
