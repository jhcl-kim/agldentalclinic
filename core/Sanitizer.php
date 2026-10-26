<?php
class Sanitizer
{
    public static function text(?string $value): string
    {
        return trim(strip_tags((string) ($value ?? '')));
    }

    public static function email(?string $value): string
    {
        return strtolower(trim(filter_var((string) ($value ?? ''), FILTER_SANITIZE_EMAIL)));
    }

    public static function int(mixed $value): int
    {
        return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }

    public static function float(mixed $value): float
    {
        return (float) filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }

    public static function phone(?string $value): string
    {
        return preg_replace('/[^\d\+\-\s\(\)]/', '', (string) ($value ?? ''));
    }

    public static function date(?string $value): string
    {
        $date = self::text($value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $timestamp = strtotime($date);

            if ($timestamp !== false) {
                return date('Y-m-d', $timestamp);
            }
        }

        return '';
    }

    public static function time(?string $value): string
    {
        $time = self::text($value);

        if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
            return $time;
        }

        return '';
    }

    public static function url(?string $value): string
    {
        return filter_var(trim((string) ($value ?? '')), FILTER_SANITIZE_URL);
    }

    public static function textarea(?string $value): string
    {
        return trim(strip_tags((string) ($value ?? '')));
    }

    public static function enum(?string $value, array $allowed, string $default = ''): string
    {
        $cleanValue = self::text($value);
        return in_array($cleanValue, $allowed, true) ? $cleanValue : $default;
    }

    public static function post(array $schema): array
    {
        $result = [];

        foreach ($schema as $field => $type) {
            $raw = $_POST[$field] ?? null;

            if (is_array($type)) {
                [$method, $args] = [$type[0], $type[1] ?? []];
                $result[$field] = self::$method($raw, $args);
                continue;
            }

            $result[$field] = self::$type($raw);
        }

        return $result;
    }
}
