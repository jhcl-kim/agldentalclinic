<?php
class ReminderChecker
{
    private static bool $ran = false;

    public static function run(): void
    {
        if (self::$ran) {
            return;
        }

        self::$ran = true;

        if (mt_rand(1, 10) !== 1) {
            return;
        }

        self::send_due_reminders();
    }

    private static function send_due_reminders(): void
    {
        try {
            $stmt = db()->prepare(
                'SELECT
                    a.id,
                    a.patient_id,
                    a.appointment_date,
                    a.start_time,
                    u.id AS uid,
                    u.email,
                    u.first_name,
                    u.last_name,
                    s.id AS sid,
                    s.name AS service_name,
                    s.price,
                    n.id AS notif_id
                 FROM appointments a
                 JOIN users u ON u.id = a.patient_id
                 JOIN services s ON s.id = a.service_id
                 JOIN notifications n ON n.user_id = a.patient_id
                    AND n.type = "reminder_24h"
                    AND n.email_sent = 0
                 WHERE a.a_status = "confirmed"
                   AND CONCAT(a.appointment_date, " ", a.start_time)
                       BETWEEN DATE_ADD(NOW(), INTERVAL 23 HOUR)
                           AND DATE_ADD(NOW(), INTERVAL 25 HOUR)
                 FOR UPDATE'
            );
            $stmt->execute();
            $rows = $stmt->fetchAll();

            foreach ($rows as $row) {
                $patient = [
                    'id' => $row['uid'],
                    'email' => $row['email'],
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                ];

                $appointment = [
                    'appointment_date' => $row['appointment_date'],
                    'start_time' => $row['start_time'],
                ];

                $service = [
                    'name' => $row['service_name'],
                    'price' => $row['price'],
                ];

                Notifier::send_reminder($patient, $appointment, $service);
            }
        } catch (PDOException $e) {
            if (IS_LOCAL) {
                error_log('ReminderChecker error: ' . $e->getMessage());
            }
        }
    }
}
