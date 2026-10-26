<?php

class Notifier {
    private static function create(int $user_id, string $type, string $title, string $message): void {
        db()->prepare(
            'INSERT INTO notifications (user_id, type, title, message)
             VALUES (?, ?, ?, ?)'
        )->execute([$user_id, $type, $title, $message]);
    }

    public static function booking_created(array $appointment, array $patient, array $service): void {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);
        $service_name = e($service['name']);
        $patient_name = $patient['first_name'] . ' ' . $patient['last_name'];

        self::create(
            $patient['id'],
            'booking_confirmed',
            'Appointment Booked',
            "Your appointment for {$service_name} on {$date} at {$time} has been received."
        );
        Mailer::send(
            $patient['email'],
            $patient_name,
            'Appointment Confirmation - ' . APP_NAME,
            self::booking_confirmed_body($patient, $appointment, $service)
        );

        $staff_message = "New booking from {$patient_name}: {$service_name} on {$date} at {$time}.";
        self::notify_staff_about_booking('dentist', $staff_message, $patient, $appointment, $service);
        self::notify_staff_about_booking('admin', $staff_message, $patient, $appointment, $service);
    }

    public static function booking_cancelled(
        array $appointment,
        array $patient,
        array $service,
        array $cancelled_by_user,
        string $reason
    ): void {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);
        $service_name = e($service['name']);
        $cancelled_by = e($cancelled_by_user['first_name'] . ' ' . $cancelled_by_user['last_name']);
        $role = ucfirst($cancelled_by_user['role']);
        $message = "Your appointment for {$service_name} on {$date} at {$time} was cancelled by {$role} ({$cancelled_by}). Reason: {$reason}";

        self::create($patient['id'], 'cancellation', 'Appointment Cancelled', $message);
        Mailer::send(
            $patient['email'],
            $patient['first_name'] . ' ' . $patient['last_name'],
            'Appointment Cancelled - ' . APP_NAME,
            self::cancellation_body($patient, $appointment, $service, $cancelled_by_user, $reason)
        );

        self::notify_other_staff_of_cancellation('dentist', $message, $patient, $appointment, $service, $cancelled_by_user, $reason);
        self::notify_other_staff_of_cancellation('admin', $message, $patient, $appointment, $service, $cancelled_by_user, $reason);
    }

    public static function cash_marked_paid(array $patient, array $appointment, array $service): void {
        $date = format_date($appointment['appointment_date']);
        $service_name = e($service['name']);

        self::create(
            $patient['id'],
            'payment_confirmed',
            'Payment Confirmed',
            "Your cash payment for {$service_name} on {$date} has been confirmed. Your appointment is now confirmed."
        );
        Mailer::send(
            $patient['email'],
            $patient['first_name'] . ' ' . $patient['last_name'],
            'Payment Confirmed - ' . APP_NAME,
            self::cash_paid_body($patient, $appointment, $service)
        );
    }

    public static function cancellation_requested(
        array $appointment,
        array $patient,
        array $service,
        string $reason
    ): void {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);
        $service_name = e($service['name']);
        $patient_name = e($patient['first_name'] . ' ' . $patient['last_name']);
        $message = "{$patient_name} requested cancellation for {$service_name} on {$date} at {$time}. Appointment ID: {$appointment['id']}. Reason: {$reason}";

        self::create(
            $patient['id'],
            'cancel_request',
            'Cancellation Request Sent',
            "Your cancellation request for {$service_name} on {$date} at {$time} was sent to the admin for approval."
        );
        Mailer::send(
            $patient['email'],
            $patient_name,
            'Cancellation Request Received - ' . APP_NAME,
            self::cancellation_request_patient_body($patient, $appointment, $service, $reason)
        );

        self::notify_staff_about_request('dentist', $message);

        $admin = self::get_admin();
        if ($admin) {
            self::create($admin['id'], 'cancel_request', 'Cancellation Request', $message);
            Mailer::send(
                $admin['email'],
                $admin['first_name'] . ' ' . $admin['last_name'],
                'Cancellation Request - ' . APP_NAME,
                self::cancellation_request_admin_body($patient, $appointment, $service, $reason)
            );
        }
    }

    public static function refund_completed(array $patient, array $appointment, array $service): void {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);
        $service_name = e($service['name']);

        self::create(
            $patient['id'],
            'refund_completed',
            'Refund Completed',
            "Your refund for {$service_name} on {$date} at {$time} has been completed and the appointment is now cancelled."
        );
        Mailer::send(
            $patient['email'],
            $patient['first_name'] . ' ' . $patient['last_name'],
            'Refund Completed - ' . APP_NAME,
            self::refund_completed_body($patient, $appointment, $service)
        );
    }

    public static function send_reminder(array $patient, array $appointment, array $service): void {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);
        $service_name = e($service['name']);

        self::create(
            $patient['id'],
            'reminder_24h',
            'Appointment Reminder',
            "Reminder: Your appointment for {$service_name} is tomorrow, {$date} at {$time}."
        );
        Mailer::send(
            $patient['email'],
            $patient['first_name'] . ' ' . $patient['last_name'],
            'Appointment Reminder - Tomorrow! - ' . APP_NAME,
            self::reminder_body($patient, $appointment, $service)
        );

        db()->prepare(
            'UPDATE notifications
             SET email_sent = 1
             WHERE user_id = ? AND type = "reminder_24h"
             ORDER BY created_at DESC
             LIMIT 1'
        )->execute([$patient['id']]);
    }

    public static function send_account_locked_email(array $user, int $minutes): void {
        Mailer::send(
            $user['email'],
            ($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''),
            'Account Temporarily Locked - ' . APP_NAME,
            '<p>Hi ' . e($user['first_name'] ?? 'there') . ',</p>
             <p>Your account has been temporarily locked for <strong>' . $minutes . ' minutes</strong>
             due to multiple failed login attempts.</p>
             <p>If this was not you, please contact us immediately.</p>
             <p>You may try again after the lock period expires.</p>'
        );
    }

    public static function password_changed(array $user): void {
        $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));

        self::create(
            $user['id'],
            'security',
            'Password Changed',
            'Your account password was changed successfully.'
        );

        Mailer::send(
            $user['email'],
            $fullName,
            'Password Changed - ' . APP_NAME,
            '<p>Hi ' . e($user['first_name'] ?? 'there') . ',</p>
             <p>Your account password was changed successfully.</p>
             <p>If you did not make this change, please secure your account immediately.</p>'
        );
    }

    private static function notify_staff_about_booking(
        string $role,
        string $message,
        array $patient,
        array $appointment,
        array $service
    ): void {
        $staff = $role === 'dentist' ? self::get_dentist() : self::get_admin();
        if (!$staff) {
            return;
        }

        self::create($staff['id'], 'new_booking', 'New Appointment', $message);
        Mailer::send(
            $staff['email'],
            $staff['first_name'] . ' ' . $staff['last_name'],
            'New Appointment - ' . APP_NAME,
            self::new_booking_staff_body($patient, $appointment, $service)
        );
    }

    private static function notify_other_staff_of_cancellation(
        string $role,
        string $message,
        array $patient,
        array $appointment,
        array $service,
        array $cancelled_by_user,
        string $reason
    ): void {
        $staff = $role === 'dentist' ? self::get_dentist() : self::get_admin();
        if (!$staff || $staff['id'] === $cancelled_by_user['id']) {
            return;
        }

        self::create($staff['id'], 'cancellation', 'Appointment Cancelled', $message);

        if ($role === 'dentist') {
            Mailer::send(
                $staff['email'],
                $staff['first_name'] . ' ' . $staff['last_name'],
                'Appointment Cancelled - ' . APP_NAME,
                self::cancellation_body($patient, $appointment, $service, $cancelled_by_user, $reason)
            );
        }
    }

    private static function notify_staff_about_request(string $role, string $message): void {
        $staff = $role === 'dentist' ? self::get_dentist() : self::get_admin();
        if ($staff) {
            self::create($staff['id'], 'cancel_request', 'Cancellation Request', $message);
        }
    }

    private static function booking_confirmed_body(array $patient, array $appointment, array $service): string {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);
        $payment_method = $appointment['payment_method'] === 'online' ? 'Online (Paid)' : 'Cash on Clinic';
        $amount = format_peso($service['price']);

        return '<p>Hi ' . e($patient['first_name']) . ',</p>
        <p>Your appointment has been successfully booked!</p>
        <div class="info-box">
            <strong>Service:</strong> ' . e($service['name']) . '<br>
            <strong>Date:</strong> ' . $date . '<br>
            <strong>Time:</strong> ' . $time . '<br>
            <strong>Amount:</strong> ' . $amount . '<br>
            <strong>Payment:</strong> ' . $payment_method . '
        </div>
        <p>Please arrive 10 minutes before your scheduled time.</p>
        <a href="' . BASE_URL . '/patient/appointments.php" class="btn">View My Appointments</a>';
    }

    private static function new_booking_staff_body(array $patient, array $appointment, array $service): string {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);
        $payment_method = $appointment['payment_method'] === 'online' ? 'Online' : 'Cash';

        return '<p>A new appointment has been booked.</p>
        <div class="info-box">
            <strong>Patient:</strong> ' . e($patient['first_name'] . ' ' . $patient['last_name']) . '<br>
            <strong>Service:</strong> ' . e($service['name']) . '<br>
            <strong>Date:</strong> ' . $date . '<br>
            <strong>Time:</strong> ' . $time . '<br>
            <strong>Payment:</strong> ' . $payment_method . '
        </div>
        <a href="' . BASE_URL . '/admin/appointments.php" class="btn">View Appointments</a>';
    }

    private static function cancellation_body(
        array $patient,
        array $appointment,
        array $service,
        array $cancelled_by,
        string $reason
    ): string {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);
        $cancelled_by_label = ucfirst($cancelled_by['role']) . ' (' . e($cancelled_by['first_name']) . ')';

        return '<p>Hi ' . e($patient['first_name']) . ',</p>
        <p>Your appointment has been cancelled.</p>
        <div class="info-box">
            <strong>Service:</strong> ' . e($service['name']) . '<br>
            <strong>Date:</strong> ' . $date . '<br>
            <strong>Time:</strong> ' . $time . '<br>
            <strong>Cancelled by:</strong> ' . $cancelled_by_label . '<br>
            <strong>Reason:</strong> ' . e($reason) . '
        </div>
        <p>You may book a new appointment anytime.</p>
        <a href="' . BASE_URL . '/patient/book.php" class="btn">Book New Appointment</a>';
    }

    private static function reminder_body(array $patient, array $appointment, array $service): string {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);

        return '<p>Hi ' . e($patient['first_name']) . ',</p>
        <p>This is a friendly reminder that you have an appointment <strong>tomorrow</strong>!</p>
        <div class="info-box">
            <strong>Service:</strong> ' . e($service['name']) . '<br>
            <strong>Date:</strong> ' . $date . '<br>
            <strong>Time:</strong> ' . $time . '
        </div>
        <p>Please arrive 10 minutes early. See you soon!</p>
        <a href="' . BASE_URL . '/patient/appointments.php" class="btn">View My Appointments</a>';
    }

    private static function cash_paid_body(array $patient, array $appointment, array $service): string {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);

        return '<p>Hi ' . e($patient['first_name']) . ',</p>
        <p>Your cash payment has been confirmed and your appointment is now <strong>Confirmed</strong>.</p>
        <div class="info-box">
            <strong>Service:</strong> ' . e($service['name']) . '<br>
            <strong>Date:</strong> ' . $date . '<br>
            <strong>Time:</strong> ' . $time . '<br>
            <strong>Amount Paid:</strong> ' . format_peso($service['price']) . '
        </div>
        <a href="' . BASE_URL . '/patient/appointments.php" class="btn">View My Appointments</a>';
    }

    private static function cancellation_request_patient_body(
        array $patient,
        array $appointment,
        array $service,
        string $reason
    ): string {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);

        return '<p>Hi ' . e($patient['first_name']) . ',</p>
        <p>Your cancellation request has been submitted for admin review.</p>
        <div class="info-box">
            <strong>Service:</strong> ' . e($service['name']) . '<br>
            <strong>Date:</strong> ' . $date . '<br>
            <strong>Time:</strong> ' . $time . '<br>
            <strong>Reason:</strong> ' . e($reason) . '
        </div>
        <p>If a refund is applicable, the admin will process it before the appointment is cancelled.</p>
        <a href="' . BASE_URL . '/patient/appointments.php" class="btn">View My Appointments</a>';
    }

    private static function cancellation_request_admin_body(
        array $patient,
        array $appointment,
        array $service,
        string $reason
    ): string {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);

        return '<p>A patient requested to cancel a confirmed appointment.</p>
        <div class="info-box">
            <strong>Patient:</strong> ' . e($patient['first_name'] . ' ' . $patient['last_name']) . '<br>
            <strong>Service:</strong> ' . e($service['name']) . '<br>
            <strong>Date:</strong> ' . $date . '<br>
            <strong>Time:</strong> ' . $time . '<br>
            <strong>Reason:</strong> ' . e($reason) . '
        </div>
        <p>Please review the request, process any refund if needed, and then finalize the cancellation.</p>
        <a href="' . BASE_URL . '/admin/appointments.php?filter=cancel_requested" class="btn">Review Requests</a>';
    }

    private static function refund_completed_body(array $patient, array $appointment, array $service): string {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);

        return '<p>Hi ' . e($patient['first_name']) . ',</p>
        <p>Your refund has been completed and your appointment is now cancelled.</p>
        <div class="info-box">
            <strong>Service:</strong> ' . e($service['name']) . '<br>
            <strong>Date:</strong> ' . $date . '<br>
            <strong>Time:</strong> ' . $time . '<br>
            <strong>Refund Status:</strong> Refunded
        </div>
        <a href="' . BASE_URL . '/patient/appointments.php" class="btn">View My Appointments</a>';
    }

    public static function auto_cancel_pending_online_slot_taken(array $patient, array $appointment, array $service): void {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);
        $service_name = e($service['name']);

        self::create(
            $patient['id'],
            'auto_cancelled',
            'Appointment Cancelled',
            "Your reservation for {$service_name} on {$date} at {$time} was cancelled because this schedule is not available anymore. Please book again."
        );
    }

    public static function auto_cancel_pending_online_timeout(array $patient, array $appointment, array $service): void {
        $date = format_date($appointment['appointment_date']);
        $time = format_time($appointment['start_time']);
        $service_name = e($service['name']);

        self::create(
            $patient['id'],
            'auto_cancelled',
            'Appointment Cancelled',
            "Your reservation for {$service_name} on {$date} at {$time} was cancelled because payment was not completed within the time limit."
        );
    }

    private static function get_dentist(): ?array {
        $stmt = db()->prepare(
            'SELECT id, email, first_name, last_name
             FROM users
             WHERE role = "dentist" AND is_active = 1
             LIMIT 1'
        );
        $stmt->execute();

        return $stmt->fetch() ?: null;
    }

    private static function get_admin(): ?array {
        $stmt = db()->prepare(
            'SELECT id, email, first_name, last_name
             FROM users
             WHERE role = "admin" AND is_active = 1
             LIMIT 1'
        );
        $stmt->execute();

        return $stmt->fetch() ?: null;
    }
}
