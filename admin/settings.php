<?php
require_once __DIR__ . '/../config/app.php';
Auth::require_admin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $settings = [
        'clinic_name' => Sanitizer::text($_POST['clinic_name'] ?? ''),
        'clinic_address' => Sanitizer::textarea($_POST['clinic_address'] ?? ''),
        'clinic_phone' => Sanitizer::phone($_POST['clinic_phone'] ?? ''),
        'clinic_email' => Sanitizer::email($_POST['clinic_email'] ?? ''),
        'clinic_open_time' => Sanitizer::time($_POST['clinic_open_time'] ?? ''),
        'clinic_close_time' => Sanitizer::time($_POST['clinic_close_time'] ?? ''),
        'slot_interval_minutes' => Sanitizer::int($_POST['slot_interval_minutes'] ?? 30),
        'lunch_break_enabled' => isset($_POST['lunch_break_enabled']) ? '1' : '0',
        'lunch_break_start' => Sanitizer::time($_POST['lunch_break_start'] ?? ''),
        'lunch_break_end' => Sanitizer::time($_POST['lunch_break_end'] ?? ''),
        'google_maps_embed' => Sanitizer::url($_POST['google_maps_embed'] ?? ''),
        'announcement_banner' => Sanitizer::textarea($_POST['announcement_banner'] ?? ''),
        'announcement_active' => isset($_POST['announcement_active']) ? '1' : '0',
    ];

    if ($settings['lunch_break_enabled'] === '1') {
        if (!$settings['lunch_break_start'] || !$settings['lunch_break_end']) {
            $error = 'Please select both lunch break start and end time.';
        } elseif ($settings['lunch_break_start'] >= $settings['lunch_break_end']) {
            $error = 'Lunch break end time must be after the start time.';
        }
    }

    if (!$error) {
        $stmt = db()->prepare(
            'INSERT INTO settings (setting_key, s_value, updated_by)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE
                s_value = VALUES(s_value),
                updated_by = VALUES(updated_by)'
        );

        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value, current_user()['id']]);
        }

        $success = 'Settings saved successfully!';
    }
}

$settings = db()->query('SELECT setting_key, s_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);

$page_title = 'Settings';
$active_page = 'settings';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/admin-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <span class="topbar-title">Settings</span>
    </div>
    <div class="top-right">
        <a href="<?= BASE_URL ?>/admin/notifications.php" class="topbar-notif <?= $active === 'notifications' ? 'active' : '' ?>" style="margin:0; display:flex; flex-direction: row; justify-content: flex-start;">
            <i class="bi bi-bell-fill" style="font-size:25px;"></i>
            <?php if ($unread_notifications > 0): ?>
            <span id="sidebarNotifBadge" class="sidebar-notif-badge" data-count="<?= $unread_notifications ?>" style="margin:0; align-self:flex-start;"></span>
            <?php endif; ?>
        </a>
        <div class="topbar-right">
            <?php require ROOT_PATH . '/assets/partials/admin-account-dropdown.php'; ?>
        </div>
    </div>
</div>

<div class="page-body">
    <?php if ($error): ?>
    <div class="alert alert-error mb-4">
        <i class="bi bi-exclamation-circle-fill"></i> <?= e($error) ?>
    </div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="alert alert-success mb-4" data-auto-dismiss>
        <i class="bi bi-check-circle-fill"></i> <?= e($success) ?>
    </div>
    <?php endif; ?>

    <form method="POST">
        <?= csrf_input() ?>

        <div class="sk-card mb-4">
            <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:16px;">
                Clinic Information
            </div>
            <div class="row g-3">
                <div class="col-12">
                    <div class="f-group">
                        <label class="f-label">Clinic Name</label>
                        <input type="text" name="clinic_name" class="f-input" value="<?= e($settings['clinic_name'] ?? APP_NAME) ?>">
                    </div>
                </div>
                <div class="col-12">
                    <div class="f-group">
                        <label class="f-label">Address</label>
                        <textarea name="clinic_address" class="f-textarea" rows="2"><?= e($settings['clinic_address'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="f-group">
                        <label class="f-label">Phone</label>
                        <input type="tel" name="clinic_phone" class="f-input" value="<?= e($settings['clinic_phone'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="f-group">
                        <label class="f-label">Email</label>
                        <input type="email" name="clinic_email" class="f-input" value="<?= e($settings['clinic_email'] ?? '') ?>">
                    </div>
                </div>
                <div class="col-12">
                    <div class="f-group">
                        <label class="f-label">Google Maps Embed URL</label>
                        <input
                            type="text"
                            name="google_maps_embed"
                            class="f-input"
                            placeholder="https://www.google.com/maps/embed?pb=..."
                            value="<?= e($settings['google_maps_embed'] ?? '') ?>"
                        >
                        <div class="f-hint">
                            Go to Google Maps -> Share -> Embed a map -> Copy the src URL only, not the full iframe.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sk-card mb-4">
            <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:16px;">
                Booking Settings
            </div>
            <div class="row g-3">
                <div class="col-sm-4">
                    <div class="f-group">
                        <label class="f-label">Opening Time</label>
                        <input type="time" name="clinic_open_time" class="f-input" value="<?= e($settings['clinic_open_time'] ?? '08:00') ?>">
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="f-group">
                        <label class="f-label">Closing Time</label>
                        <input type="time" name="clinic_close_time" class="f-input" value="<?= e($settings['clinic_close_time'] ?? '17:00') ?>">
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="f-group">
                        <label class="f-label">Slot Interval (minutes)</label>
                        <select name="slot_interval_minutes" class="f-select">
                            <?php foreach ([15, 30, 45, 60] as $interval): ?>
                            <option value="<?= $interval ?>" <?= ($settings['slot_interval_minutes'] ?? '30') == $interval ? 'selected' : '' ?>>
                                <?= $interval ?> min
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="f-hint">How frequently time slots are generated.</div>
                    </div>
                </div>
                <div class="col-12">
                    <div style="padding:14px;border:1px solid var(--n100);border-radius:16px;background:var(--off);">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
                            <input
                                type="checkbox"
                                name="lunch_break_enabled"
                                id="lunchBreakEnabled"
                                <?= ($settings['lunch_break_enabled'] ?? '0') === '1' ? 'checked' : '' ?>
                                style="width:16px;height:16px;cursor:pointer;"
                            >
                            <label for="lunchBreakEnabled" style="font-size:13px;font-weight:600;color:var(--n800);cursor:pointer;">
                                Enable daily lunch break
                            </label>
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="f-group" style="margin-bottom:0;">
                                    <label class="f-label">Lunch Break Start</label>
                                    <input type="time" name="lunch_break_start" class="f-input" value="<?= e($settings['lunch_break_start'] ?? '12:00') ?>">
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="f-group" style="margin-bottom:0;">
                                    <label class="f-label">Lunch Break End</label>
                                    <input type="time" name="lunch_break_end" class="f-input" value="<?= e($settings['lunch_break_end'] ?? '13:30') ?>">
                                </div>
                            </div>
                        </div>
                        <div class="f-hint">When enabled, matching slots are blocked automatically every clinic day.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sk-card mb-4">
            <div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:16px;">
                Announcement Banner
            </div>
            <div class="f-group">
                <label class="f-label">Message</label>
                <textarea
                    name="announcement_banner"
                    class="f-textarea"
                    rows="2"
                    placeholder="e.g. We will be closed on Dec 25. Happy Holidays!"
                ><?= e($settings['announcement_banner'] ?? '') ?></textarea>
            </div>
            <div style="display:flex;align-items:center;gap:10px;">
                <input
                    type="checkbox"
                    name="announcement_active"
                    id="annActive"
                    <?= ($settings['announcement_active'] ?? '0') === '1' ? 'checked' : '' ?>
                    style="width:16px;height:16px;cursor:pointer;"
                >
                <label for="annActive" style="font-size:13px;font-weight:500;color:var(--n800);cursor:pointer;">
                    Show announcement on landing page
                </label>
            </div>
        </div>

        <div class="d-flex justify-content-end">
            <button type="submit" class="btn-primary">
                <i class="bi bi-floppy-fill"></i> Save All Settings
            </button>
        </div>
    </form>
</div>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
