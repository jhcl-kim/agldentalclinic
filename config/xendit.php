<?php

define('XENDIT_SECRET_KEY', $_ENV['XENDIT_SECRET_KEY'] ?? '');
define('XENDIT_PUBLIC_KEY', $_ENV['XENDIT_PUBLIC_KEY'] ?? '');
define('XENDIT_WEBHOOK_TOKEN', $_ENV['XENDIT_WEBHOOK_TOKEN'] ?? '');

define('XENDIT_API_URL', 'https://api.xendit.co');

function xendit_secret_key(): string {
    return xendit_env_value('XENDIT_SECRET_KEY');
}

function xendit_public_key(): string {
    return xendit_env_value('XENDIT_PUBLIC_KEY');
}

function xendit_webhook_token(): string {
    return xendit_env_value('XENDIT_WEBHOOK_TOKEN');
}

function xendit_env_value(string $primary_key): string {
    $value = $_ENV[$primary_key] ?? '';

    if (is_array($value)) {
        $value = reset($value) ?: '';
    }

    return trim((string) $value);
}

function xendit_create_link(int $amount, string $description, int $appointment_id): array {
    $external_id = 'agl-appt-' . $appointment_id . '-' . bin2hex(random_bytes(4));

    $payload = [
        'external_id' => $external_id,
        'amount' => $amount,
        'description' => $description,
        'invoice_duration' => 86400,
        'currency' => 'PHP',
        'success_redirect_url' => BASE_URL . '/patient/book-confirm.php?appointment_id=' . $appointment_id . '&status=paid',
        'failure_redirect_url' => BASE_URL . '/patient/book-confirm.php?appointment_id=' . $appointment_id . '&status=failed',
        'should_send_email' => false,
        'metadata' => [
            'appointment_id' => (string) $appointment_id,
        ],
    ];

    $response = xendit_request('POST', '/v2/invoices', $payload);

    return [
        'url' => $response['invoice_url'] ?? '',
        'link_id' => $response['id'] ?? '',
        'external_id' => $response['external_id'] ?? $external_id,
    ];
}

function xendit_create_refund(
    int $amount,
    string $payment_request_id,
    string $reason = 'REQUESTED_BY_CUSTOMER',
    ?string $notes = null
): array {
    $payload = [
        'reference_id' => 'agl-refund-' . $payment_request_id . '-' . bin2hex(random_bytes(4)),
        'payment_request_id' => $payment_request_id,
        'currency' => 'PHP',
        'amount' => $amount,
        'reason' => xendit_normalize_refund_reason($reason),
    ];

    if ($notes !== null && trim($notes) !== '') {
        $payload['metadata'] = [
            'notes' => trim($notes),
        ];
    }

    return xendit_request('POST', '/refunds', $payload);
}

function xendit_get_invoice(string $invoice_id): array {
    return xendit_request('GET', '/v2/invoices/' . rawurlencode($invoice_id));
}

function xendit_request(string $method, string $endpoint, array $payload = []): array {
    $secret_key = xendit_secret_key();
    if ($secret_key === '' || str_contains($secret_key, 'your_test_secret_key')) {
        throw new RuntimeException('Xendit secret key is missing or still using a placeholder value in .env.');
    }

    $ch = curl_init(XENDIT_API_URL . $endpoint);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode($secret_key . ':'),
        ],
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 30,
    ]);

    if (!empty($payload)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $result = curl_exec($ch);
    $error = curl_error($ch);
    $status_code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($error) {
        throw new RuntimeException('Xendit cURL error: ' . $error);
    }

    $decoded = json_decode((string) $result, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Xendit returned an unreadable response.');
    }

    if ($status_code >= 400 || isset($decoded['error']) || isset($decoded['errors'])) {
        throw new RuntimeException(xendit_error_message($decoded, $status_code));
    }

    return $decoded;
}

function xendit_error_message(array $response, int $status_code): string {
    if (!empty($response['message']) && is_string($response['message'])) {
        return $response['message'];
    }

    if (!empty($response['error']) && is_string($response['error'])) {
        return $response['error'];
    }

    if (!empty($response['errors']) && is_array($response['errors'])) {
        $messages = [];
        foreach ($response['errors'] as $error) {
            if (is_array($error)) {
                $messages[] = $error['message'] ?? $error['detail'] ?? $error['code'] ?? 'Unknown Xendit error';
            }
        }

        if ($messages) {
            return implode(' | ', $messages);
        }
    }

    return 'Xendit request failed with HTTP ' . $status_code . '.';
}

function xendit_verify_webhook(string $raw_body, string $token_header): bool {
    $expected_token = xendit_webhook_token();

    if ($expected_token === '' || $token_header === '') {
        return false;
    }

    return hash_equals($expected_token, trim($token_header));
}

function xendit_normalize_refund_reason(string $reason): string {
    $reason = strtoupper(trim($reason));

    return match ($reason) {
        'REQUESTED_BY_CUSTOMER' => $reason,
        'FRAUDULENT' => $reason,
        'DUPLICATE' => $reason,
        'CANCELLATION' => $reason,
        default => 'REQUESTED_BY_CUSTOMER',
    };
}
