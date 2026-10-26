<?php
define('GOOGLE_CLIENT_ID', $_ENV['GOOGLE_CLIENT_ID'] ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');

// In local/dev (including ngrok tunnels), always use current BASE_URL callback.
// This avoids stale localhost paths in .env breaking OAuth redirects.
$googleCallbackFromBaseUrl = BASE_URL . '/auth/google-callback.php';
$googleRedirectFromEnv = trim($_ENV['GOOGLE_REDIRECT_URI'] ?? '');
$googleRedirectUri = IS_LOCAL
    ? $googleCallbackFromBaseUrl
    : ($googleRedirectFromEnv !== '' ? $googleRedirectFromEnv : $googleCallbackFromBaseUrl);

define('GOOGLE_REDIRECT_URI', $googleRedirectUri);

define('GOOGLE_AUTH_URL', 'https://accounts.google.com/o/oauth2/v2/auth');
define('GOOGLE_TOKEN_URL', 'https://oauth2.googleapis.com/token');
define('GOOGLE_USER_URL', 'https://www.googleapis.com/oauth2/v3/userinfo');

function google_auth_url(?string $state = null): string
{
    $params = http_build_query([
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'access_type' => 'online',
        'state' => $state ?? csrf_token(),
    ]);

    return GOOGLE_AUTH_URL . '?' . $params;
}

function google_exchange_code(string $code): array
{
    $ch = curl_init(GOOGLE_TOKEN_URL);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'code' => $code,
            'client_id' => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri' => GOOGLE_REDIRECT_URI,
            'grant_type' => 'authorization_code',
        ]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);

    $result = curl_exec($ch);
    curl_close($ch);

    return json_decode($result, true) ?? [];
}

function google_get_user(string $accessToken): array
{
    $ch = curl_init(GOOGLE_USER_URL);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken],
    ]);

    $result = curl_exec($ch);
    curl_close($ch);

    return json_decode($result, true) ?? [];
}
