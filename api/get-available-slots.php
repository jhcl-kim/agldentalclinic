<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_login();

$serviceId = Sanitizer::int($_GET['service_id'] ?? 0);
$date = Sanitizer::date($_GET['date'] ?? '');

if (!$serviceId || !$date) {
    json_error('Missing parameters.');
}

if (strtotime($date) < strtotime('today')) {
    json_error('Date must be today or in the future.');
}

$stmt = db()->prepare('SELECT duration_minutes FROM services WHERE id = ? AND is_active = 1');
$stmt->execute([$serviceId]);
$service = $stmt->fetch();

if (!$service) {
    json_error('Service not found.');
}

$duration = (int) $service['duration_minutes'];
$openTime = get_setting('clinic_open_time', '08:00');
$closeTime = get_setting('clinic_close_time', '17:00');
$interval = (int) get_setting('slot_interval_minutes', '30');
$lunchBreak = get_daily_lunch_break();

$dayOfWeek = date('N', strtotime($date));
if ($dayOfWeek == 7) {
    json_success('No slots', ['slots' => []]);
}

if ($dayOfWeek == 6) {
    $closeTime = '12:00';
}

$blockedStmt = db()->prepare(
    'SELECT start_time, end_time
     FROM blocked_slots
     WHERE blocked_date = ?'
);
$blockedStmt->execute([$date]);
$blockedSlots = $blockedStmt->fetchAll();

foreach ($blockedSlots as $blockedSlot) {
    if ($blockedSlot['start_time'] === null) {
        json_success('No slots', ['slots' => []]);
    }
}

$bookedStmt = db()->prepare(
    'SELECT start_time, end_time
     FROM appointments
     WHERE appointment_date = ? 
       AND a_status NOT IN ("cancelled")
       AND NOT (a_status = "pending" AND payment_method = "online")'
);
$bookedStmt->execute([$date]);
$bookedSlots = $bookedStmt->fetchAll();

$slots = [];
$current = strtotime($date . ' ' . $openTime);
$closeTimestamp = strtotime($date . ' ' . $closeTime);
$now = time();

while ($current + ($duration * 60) <= $closeTimestamp) {
    $slotStart = date('H:i', $current);
    $slotEnd = date('H:i', $current + ($duration * 60));

    if (!can_book_appointment_time($date, $slotStart)) {
        $current += $interval * 60;
        continue;
    }

    $isBlocked = false;
    if ($lunchBreak && time_ranges_overlap($slotStart, $slotEnd, $lunchBreak['start'], $lunchBreak['end'])) {
        $isBlocked = true;
    }

    foreach ($blockedSlots as $blockedSlot) {
        if (
            $blockedSlot['start_time']
            && time_ranges_overlap($slotStart, $slotEnd, $blockedSlot['start_time'], $blockedSlot['end_time'])
        ) {
            $isBlocked = true;
            break;
        }
    }

    if ($isBlocked) {
        $current += $interval * 60;
        continue;
    }

    $isBooked = false;
    foreach ($bookedSlots as $bookedSlot) {
        if ($slotStart < $bookedSlot['end_time'] && $slotEnd > $bookedSlot['start_time']) {
            $isBooked = true;
            break;
        }
    }

    if ($isBooked) {
        $current += $interval * 60;
        continue;
    }

    $slots[] = [
        'time' => $slotStart,
        'label' => date('g:i A', $current),
    ];

    $current += $interval * 60;
}

json_success('ok', ['slots' => $slots]);
