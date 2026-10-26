<?php
class CSRF
{
    private const TOKEN_KEY = '_csrf_token';
    private const TOKEN_LENGTH = 64;

    public static function token(): string
    {
        if (empty($_SESSION[self::TOKEN_KEY])) {
            $_SESSION[self::TOKEN_KEY] = generate_token(self::TOKEN_LENGTH);
        }

        return $_SESSION[self::TOKEN_KEY];
    }

    public static function verify(): void
    {
        $submitted = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? '';

        if (!hash_equals(self::token(), (string) $submitted)) {
            if (is_ajax()) {
                json_error('Invalid CSRF token.', 403);
            }

            http_response_code(403);
            die('403 Forbidden - Invalid CSRF token.');
        }
    }

    public static function input(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }
}

function csrf_token(): string
{
    return CSRF::token();
}

function csrf_verify(): void
{
    CSRF::verify();
}

function csrf_input(): string
{
    return CSRF::input();
}
