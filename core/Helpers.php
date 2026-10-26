<?php

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function flash(string $key, string $message): void {
    $_SESSION['flash_' . $key] = $message;
}

function get_flash(string $key): ?string {
    $message = $_SESSION['flash_' . $key] ?? null;
    unset($_SESSION['flash_' . $key]);

    return $message;
}

function e(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function format_date(string $date): string {
    return date('F j, Y', strtotime($date));
}

function format_time(string $time): string {
    return date('g:i A', strtotime($time));
}

function format_peso(float $amount): string {
    return '₱' . number_format($amount, 2);
}

function generate_token(int $length = 64): string {
    return bin2hex(random_bytes($length / 2));
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function current_role(): ?string {
    return $_SESSION['user']['role'] ?? null;
}

function is_logged_in(): bool {
    return isset($_SESSION['user']['id']);
}

function get_setting(string $key, string $default = ''): string {
    static $cache = [];

    if (!isset($cache[$key])) {
        $stmt = db()->prepare('SELECT s_value FROM settings WHERE setting_key = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        $cache[$key] = $row ? (string) $row['s_value'] : $default;
    }

    return $cache[$key];
}

function profile_photo_url(?string $photo, string $name = ''): string {
    if ($photo && file_exists(UPLOAD_PATH . $photo)) {
        return UPLOAD_URL . e($photo);
    }

    return '';
}

function get_initials(?string $first, ?string $last): string {
    $f = strtoupper(substr($first ?? '', 0, 1));
    $l = strtoupper(substr($last ?? '', 0, 1));

    return $f . $l ?: '?';
}

function truncate(string $text, int $max = 80): string {
    if (mb_strlen($text) <= $max) {
        return $text;
    }

    return mb_substr($text, 0, $max) . '…';
}

function json_response(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function json_error(string $message, int $status = 400): void {
    json_response(['success' => false, 'message' => $message], $status);
}

function json_success(string $message, array $extra = []): void {
    json_response(array_merge(['success' => true, 'message' => $message], $extra));
}

function is_ajax(): bool {
    $requested_with = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';

    return $requested_with === 'xmlhttprequest'
        || str_contains($accept, 'application/json');
}

function get_ip(): string {
    return $_SERVER['HTTP_CLIENT_IP']
        ?? $_SERVER['HTTP_X_FORWARDED_FOR']
        ?? $_SERVER['REMOTE_ADDR']
        ?? '0.0.0.0';
}

function end_time(string $start, int $duration_minutes): string {
    $timestamp = strtotime($start) + ($duration_minutes * 60);

    return date('H:i', $timestamp);
}

function can_book_appointment_time(string $date, string $time, int $lead_minutes = 30): bool {
    $slot_timestamp = strtotime($date . ' ' . $time);

    if ($slot_timestamp === false) {
        return false;
    }

    return $slot_timestamp > time() + ($lead_minutes * 60);
}

function time_ranges_overlap(string $startA, string $endA, string $startB, string $endB): bool {
    return $startA < $endB && $endA > $startB;
}

function get_daily_lunch_break(): ?array {
    if (get_setting('lunch_break_enabled', '0') !== '1') {
        return null;
    }

    $start = get_setting('lunch_break_start', '12:00');
    $end = get_setting('lunch_break_end', '13:30');

    if (!$start || !$end || $start >= $end) {
        return null;
    }

    return [
        'start' => $start,
        'end' => $end,
    ];
}

function is_within_daily_lunch_break(string $startTime, string $endTime): bool {
    $lunchBreak = get_daily_lunch_break();

    if (!$lunchBreak) {
        return false;
    }

    return time_ranges_overlap($startTime, $endTime, $lunchBreak['start'], $lunchBreak['end']);
}

function stars_html(int $rating): string {
    $html = '';

    for ($i = 1; $i <= 5; $i++) {
        $html .= $i <= $rating ? '★' : '☆';
    }

    return '<span class="stars">' . $html . '</span>';
}

function status_badge(string $status): string {
    $badge_map = [
        'pending' => ['label' => 'Pending', 'class' => 'sk-badge-amber'],
        'confirmed' => ['label' => 'Confirmed', 'class' => 'sk-badge-navy'],
        'cancel_requested' => ['label' => 'Cancel Requested', 'class' => 'sk-badge-amber'],
        'completed' => ['label' => 'Completed', 'class' => 'sk-badge-green'],
        'cancelled' => ['label' => 'Cancelled', 'class' => 'sk-badge-red'],
        'cash' => ['label' => 'Cash', 'class' => 'sk-badge-navy'],
        'unpaid' => ['label' => 'Unpaid', 'class' => 'sk-badge-amber'],
        'paid' => ['label' => 'Paid', 'class' => 'sk-badge-green'],
        'refunded' => ['label' => 'Refunded', 'class' => 'sk-badge-navy'],
    ];

    $info = $badge_map[$status] ?? [
        'label' => ucfirst($status),
        'class' => 'sk-badge-navy',
    ];

    return '<span class="sk-badge ' . $info['class'] . '">' . $info['label'] . '</span>';
}
