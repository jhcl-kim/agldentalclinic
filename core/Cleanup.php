<?php
class Cleanup
{
    private static bool $ran = false;

    public static function run(): void
    {
        if (self::$ran) {
            return;
        }

        self::$ran = true;

        if (mt_rand(1, 20) !== 1) {
            return;
        }

        self::delete_unverified_users();
        RateLimiter::clean_old_attempts();
        self::cancel_expired_pending_online_appointments();
    }

    private static function delete_unverified_users(): void
    {
        try {
            db()->prepare(
                'DELETE FROM email_verifications WHERE expires_at < NOW()'
            )->execute();

            db()->prepare(
                'DELETE FROM users
                 WHERE is_verified = 0
                   AND google_id IS NULL
                   AND created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)
                   AND id NOT IN (
                       SELECT user_id FROM email_verifications WHERE expires_at > NOW()
                   )'
            )->execute();
        } catch (PDOException $e) {
            if (IS_LOCAL) {
                error_log('Cleanup error: ' . $e->getMessage());
            }
        }
    }

    private static function cancel_expired_pending_online_appointments(): void
    {
        try {
            $stmt = db()->prepare(
                'SELECT
                    a.id,
                    a.patient_id,
                    a.appointment_date,
                    a.start_time,
                    u.email,
                    u.first_name,
                    u.last_name,
                    s.name AS service_name,
                    s.price
                 FROM appointments a
                 JOIN users u ON u.id = a.patient_id
                 JOIN services s ON s.id = a.service_id
                 LEFT JOIN payments p ON p.appointment_id = a.id
                 WHERE a.a_status = "pending"
                   AND a.payment_method = "online"
                   AND COALESCE(p.p_status, "unpaid") = "unpaid"
                   AND a.created_at < DATE_SUB(NOW(), INTERVAL 2 HOUR)
                 FOR UPDATE'
            );
            $stmt->execute();
            $expired_appointments = $stmt->fetchAll();

            foreach ($expired_appointments as $appt) {
                db()->prepare(
                    'UPDATE appointments
                     SET a_status = "cancelled", cancel_reason = ?
                     WHERE id = ?'
                )->execute(['Payment not completed within the time limit', $appt['id']]);

                $patient = [
                    'id' => $appt['patient_id'],
                    'email' => $appt['email'],
                    'first_name' => $appt['first_name'],
                    'last_name' => $appt['last_name'],
                ];
                
                $appointment = [
                    'appointment_date' => $appt['appointment_date'],
                    'start_time' => $appt['start_time'],
                ];

                $service = [
                    'name' => $appt['service_name'],
                    'price' => $appt['price'],
                ];

                Notifier::auto_cancel_pending_online_timeout($patient, $appointment, $service);
            }
        } catch (PDOException $e) {
            if (IS_LOCAL) {
                error_log('Cleanup error: ' . $e->getMessage());
            }
        }
    }
}
