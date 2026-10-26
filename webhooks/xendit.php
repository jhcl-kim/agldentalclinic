<?php
define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/config/env.php';
require_once ROOT_PATH . '/config/db.php';
require_once ROOT_PATH . '/config/mail.php';
require_once ROOT_PATH . '/config/xendit.php';
require_once ROOT_PATH . '/core/Helpers.php';
require_once ROOT_PATH . '/core/Sanitizer.php';
require_once ROOT_PATH . '/core/Mailer.php';
require_once ROOT_PATH . '/core/Notifier.php';

const XENDIT_PAYMENT_EVENTS = [
    'invoice.paid',
    'payment_session.completed',
    'payment.capture',
    'payment.succeeded',
];

const XENDIT_REFUND_EVENTS = [
    'refund.succeeded',
    'refund.failed',
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$raw_body = file_get_contents('php://input');
if ($raw_body === '' || $raw_body === false) {
    http_response_code(400);
    exit('Empty body.');
}

$callback_token = $_SERVER['HTTP_X_CALLBACK_TOKEN'] ?? '';
if ($callback_token === '') {
    http_response_code(401);
    log_xendit_error('Xendit webhook: missing x-callback-token header.');
    exit('Missing token.');
}

if (empty(XENDIT_WEBHOOK_TOKEN) || XENDIT_WEBHOOK_TOKEN === 'whsk_your_webhook_secret') {
    http_response_code(500);
    log_xendit_error('Xendit webhook: XENDIT_WEBHOOK_TOKEN is not configured in .env.');
    exit('Webhook token not configured.');
}

if (!xendit_verify_webhook($raw_body, $callback_token)) {
    http_response_code(401);
    log_xendit_error('Xendit webhook: invalid callback token.');
    exit('Invalid token.');
}

$payload = json_decode($raw_body, true);
if (!is_array($payload)) {
    http_response_code(400);
    exit('Invalid payload.');
}

[$event_type, $event_data] = xendit_extract_event($payload);
$looks_like_paid_invoice = xendit_looks_like_paid_invoice($payload, $event_data);

if ($event_type === '' && !$looks_like_paid_invoice) {
    http_response_code(200);
    exit('Event ignored.');
}

log_xendit_error('Xendit webhook event: ' . $event_type);

if (in_array($event_type, XENDIT_REFUND_EVENTS, true)) {
    handle_xendit_refund_event($event_type, $event_data);
    exit;
}

if (in_array($event_type, XENDIT_PAYMENT_EVENTS, true) || $looks_like_paid_invoice) {
    handle_xendit_payment_event($event_type, $event_data);
    exit;
}

http_response_code(200);
exit('Event ignored.');

function xendit_extract_event(array $payload): array {
    $event = strtolower((string) ($payload['event'] ?? $payload['data']['event'] ?? ''));

    if (isset($payload['data']['data']) && is_array($payload['data']['data'])) {
        return [$event, $payload['data']['data']];
    }

    if (isset($payload['data']) && is_array($payload['data'])) {
        return [$event, $payload['data']];
    }

    return [$event, $payload];
}

function xendit_looks_like_paid_invoice(array $payload, array $event_data): bool {
    $status = strtoupper((string) ($event_data['status'] ?? $payload['status'] ?? ''));

    return in_array($status, ['PAID', 'SUCCEEDED', 'COMPLETED'], true);
}

function handle_xendit_refund_event(string $event_type, array $event_data): void {
    $payment_id = (string) (
        $event_data['payment_request_id']
        ?? $event_data['payment_id']
        ?? $event_data['data']['payment_request_id']
        ?? $event_data['data']['payment_id']
        ?? ''
    );

    $refund_status = strtoupper((string) (
        $event_data['status']
        ?? $event_data['data']['status']
        ?? ''
    ));

    if ($payment_id === '') {
        http_response_code(200);
        exit('Refund event missing payment reference.');
    }

    $stmt = db()->prepare(
        'SELECT p.id,
                p.appointment_id,
                p.p_status,
                p.amount,
                a.patient_id,
                a.a_status,
                a.appointment_date,
                a.start_time,
                s.name AS service_name,
                s.price,
                u.email,
                u.first_name,
                u.last_name
         FROM payments p
         JOIN appointments a ON a.id = p.appointment_id
         JOIN services s ON s.id = a.service_id
         JOIN users u ON u.id = a.patient_id
         WHERE p.xendit_payment_id = ?
         LIMIT 1'
    );
    $stmt->execute([$payment_id]);
    $payment = $stmt->fetch();

    if (!$payment) {
        log_xendit_error('Xendit refund webhook: payment record not found for payment_id=' . $payment_id);
        http_response_code(200);
        exit('Payment record not found.');
    }

    if ($refund_status !== '' && $refund_status !== 'SUCCEEDED') {
        http_response_code(200);
        exit('Refund event acknowledged.');
    }

    try {
        db()->beginTransaction();

        db()->prepare(
            'UPDATE payments
             SET p_status = "refunded"
             WHERE id = ?'
        )->execute([$payment['id']]);

        db()->prepare(
            'UPDATE appointments
             SET a_status = "cancelled", cancelled_at = NOW()
             WHERE id = ? AND a_status IN ("cancel_requested", "confirmed")'
        )->execute([$payment['appointment_id']]);

        db()->commit();

        $patient = [
            'id' => $payment['patient_id'],
            'email' => $payment['email'],
            'first_name' => $payment['first_name'],
            'last_name' => $payment['last_name'],
        ];
        $service = [
            'name' => $payment['service_name'],
            'price' => $payment['price'],
        ];

        Notifier::refund_completed($patient, $payment, $service);
        log_xendit_error('Xendit webhook: refund completed for appointment ' . $payment['appointment_id']);

        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Refund processed.']);
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }

        log_xendit_error('Xendit refund webhook error: ' . $e->getMessage());
        http_response_code(500);
        exit('Processing error.');
    }
}

function handle_xendit_payment_event(string $event_type, array $event_data): void {
    $invoice_id = (string) (
        $event_data['id']
        ?? $event_data['invoice_id']
        ?? $event_data['data']['id']
        ?? $event_data['data']['invoice_id']
        ?? ''
    );
    $payment_request_id = (string) (
        $event_data['payment_request_id']
        ?? $event_data['payment_id']
        ?? $event_data['data']['payment_request_id']
        ?? $event_data['data']['payment_id']
        ?? ''
    );
    $external_id = (string) (
        $event_data['external_id']
        ?? $event_data['data']['external_id']
        ?? ''
    );
    $status = strtoupper((string) (
        $event_data['status']
        ?? $event_data['data']['status']
        ?? ''
    ));
    $payment_channel = (string) (
        $event_data['payment_channel']
        ?? $event_data['payment_method']
        ?? $event_data['ewallet_type']
        ?? $event_data['bank_code']
        ?? $event_data['data']['payment_channel']
        ?? $event_data['data']['payment_method']
        ?? ''
    );

    if ($status !== '' && !in_array($status, ['PAID', 'SUCCEEDED', 'COMPLETED'], true)) {
        http_response_code(200);
        exit('Payment event acknowledged.');
    }

    log_xendit_error("Xendit: invoice_id={$invoice_id}, payment_request_id={$payment_request_id}, external_id={$external_id}, channel={$payment_channel}");

    $payment = find_xendit_payment_record($invoice_id, $payment_request_id, $external_id);
    if (!$payment) {
        log_xendit_error('Xendit webhook: payment record not found for invoice_id=' . $invoice_id . ' payment_request_id=' . $payment_request_id);
        http_response_code(200);
        exit('Payment record not found.');
    }

    if ($payment['p_status'] === 'paid') {
        http_response_code(200);
        exit('Already paid.');
    }

    try {
        db()->beginTransaction();

        db()->prepare(
            'UPDATE payments
             SET p_status = "paid",
                 paid_at = NOW(),
                 xendit_payment_id = ?,
                 xendit_link_id = COALESCE(NULLIF(?, ""), xendit_link_id),
                 xendit_source = ?
             WHERE id = ?'
        )->execute([
            $payment_request_id !== '' ? $payment_request_id : $invoice_id,
            $invoice_id,
            $payment_channel,
            $payment['id'],
        ]);

        db()->prepare(
            'UPDATE appointments
             SET a_status = "confirmed"
             WHERE id = ? AND a_status IN ("pending", "confirmed")'
        )->execute([$payment['appointment_id']]);

        db()->commit();

        $patient = [
            'id' => $payment['patient_id'],
            'email' => $payment['email'],
            'first_name' => $payment['first_name'],
            'last_name' => $payment['last_name'],
        ];

        $appointment_stmt = db()->prepare(
            'SELECT appointment_date,
                    start_time,
                    payment_method
             FROM appointments
             WHERE id = ?'
        );
        $appointment_stmt->execute([$payment['appointment_id']]);
        $appointment = $appointment_stmt->fetch();

        $service = [
            'name' => $payment['service_name'],
            'price' => $payment['price'],
        ];

        Notifier::booking_created($appointment, $patient, $service);
        log_xendit_error('Xendit webhook: appointment ' . $payment['appointment_id'] . ' confirmed and payment marked paid.');

        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Payment processed.']);
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }

        log_xendit_error('Xendit webhook error: ' . $e->getMessage());
        http_response_code(500);
        exit('Processing error.');
    }
}

function find_xendit_payment_record(string $invoice_id, string $payment_request_id, string $external_id): array|false {
    $stmt = db()->prepare(
        'SELECT p.id,
                p.appointment_id,
                p.p_status,
                p.amount,
                a.patient_id,
                a.a_status,
                s.name AS service_name,
                s.price,
                u.email,
                u.first_name,
                u.last_name
         FROM payments p
         JOIN appointments a ON a.id = p.appointment_id
         JOIN services s ON s.id = a.service_id
         JOIN users u ON u.id = a.patient_id
         WHERE p.xendit_link_id = ?
         LIMIT 1'
    );
    $stmt->execute([$invoice_id]);
    $payment = $stmt->fetch();

    if ($payment || ($payment_request_id === '' && $external_id === '')) {
        return $payment;
    }

    if ($payment_request_id !== '') {
        $fallback_stmt = db()->prepare(
            'SELECT p.id,
                    p.appointment_id,
                    p.p_status,
                    p.amount,
                    a.patient_id,
                    a.a_status,
                    s.name AS service_name,
                    s.price,
                    u.email,
                    u.first_name,
                    u.last_name
             FROM payments p
             JOIN appointments a ON a.id = p.appointment_id
             JOIN services s ON s.id = a.service_id
             JOIN users u ON u.id = a.patient_id
             WHERE p.xendit_payment_id = ?
             LIMIT 1'
        );
        $fallback_stmt->execute([$payment_request_id]);
        $payment = $fallback_stmt->fetch();

        if ($payment) {
            return $payment;
        }
    }

    return false;
}

function log_xendit_error(string $message): void {
    if (IS_LOCAL) {
        error_log($message);
    }
}

