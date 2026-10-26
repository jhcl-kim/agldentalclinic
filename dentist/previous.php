<?php
// ============================================================
//  DENTIST — Previous Appointments
//  All completed and cancelled appointments, searchable
//  by patient name or date range.
// ============================================================
require_once __DIR__ . '/../config/app.php';
Auth::require_dentist();
Auth::require_complete_profile();

$search     = Sanitizer::text($_GET['search']   ?? '');
$date_from  = Sanitizer::date($_GET['from']     ?? '');
$date_to    = Sanitizer::date($_GET['to']       ?? '');
$filter     = Sanitizer::enum($_GET['filter'] ?? 'all', ['all','completed','cancelled']);

$where  = ['a.appointment_date <= CURDATE()'];
$params = [];

if ($filter !== 'all') {
    $where[]  = 'a.a_status = ?';
    $params[] = $filter;
} else {
    $where[] = 'a.a_status IN ("completed","cancelled")';
}

if ($search) {
    $where[]  = '(u.first_name LIKE ? OR u.last_name LIKE ? OR s.name LIKE ?)';
    $like     = '%' . $search . '%';
    $params   = array_merge($params, [$like, $like, $like]);
}
if ($date_from) { $where[] = 'a.appointment_date >= ?'; $params[] = $date_from; }
if ($date_to)   { $where[] = 'a.appointment_date <= ?'; $params[] = $date_to; }

$sql = 'SELECT a.id, a.appointment_date, a.start_time, a.end_time,
               a.a_status, a.dentist_notes, a.cancel_reason,
               s.name AS service_name,
               u.first_name, u.last_name, u.profile_photo,
               p.p_status AS payment_status
        FROM appointments a
        JOIN services s ON s.id = a.service_id
        JOIN users u ON u.id = a.patient_id
        LEFT JOIN payments p ON p.appointment_id = a.id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY a.appointment_date DESC, a.start_time DESC
        LIMIT 100';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

$page_title  = 'Previous Appointments';
$active_page = 'previous';
require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/dentist-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <span class="topbar-title">Previous Appointments</span>
    </div>
    <div class="top-right">
        <a href="<?= BASE_URL ?>/dentist/notifications.php" class="topbar-notif <?= $active === 'notifications' ? 'active' : '' ?>" style="margin:0; display:flex; flex-direction: row; justify-content: flex-start;">
            <i class="bi bi-bell-fill" style="font-size:25px;"></i>
            <?php if ($unread_notifications > 0): ?>
            <span id="sidebarNotifBadge" class="sidebar-notif-badge" data-count="<?= $unread_notifications ?>" style="margin:0; align-self:flex-start;"></span>
            <?php endif; ?>
        </a>
        <div class="topbar-right">
            <?php require ROOT_PATH . '/assets/partials/dentist-account-dropdown.php'; ?>
        </div>
    </div>
</div>

<div class="page-body">

    <!-- Filters -->
    <div class="sk-card mb-4 appointments-filter-card">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
            <div class="f-group" style="flex:1;min-width:160px;margin-bottom:0;">
                <label class="f-label">Search Patient / Service</label>
                <input type="text" name="search" class="f-input"
                       placeholder="Name or service…"
                       value="<?= e($search) ?>">
            </div>
            <div class="f-group" style="min-width:130px;margin-bottom:0;">
                <label class="f-label">From</label>
                <input type="date" name="from" class="f-input" value="<?= e($date_from) ?>">
            </div>
            <div class="f-group" style="min-width:130px;margin-bottom:0;">
                <label class="f-label">To</label>
                <input type="date" name="to" class="f-input" value="<?= e($date_to) ?>">
            </div>
            <div class="f-group" style="min-width:130px;margin-bottom:0;">
                <label class="f-label">Status</label>
                <select name="filter" class="f-select">
                    <option value="all"       <?= $filter === 'all'       ? 'selected' : '' ?>>All</option>
                    <option value="completed" <?= $filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= $filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <button type="submit" class="btn-primary" style="height:40px;">
                <i class="bi bi-search"></i> Search
            </button>
            <?php if ($search || $date_from || $date_to || $filter !== 'all'): ?>
            <a href="?" class="btn-white" style="height:40px;">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($appointments)): ?>
    <div class="empty-state sk-card">
        <i class="bi bi-clock-history"></i>
        <p>No previous appointments found.</p>
    </div>
    <?php else: ?>

    <div class="table-wrap prv-table-wrap">
        <table class="prv-table">
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Service</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Notes</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $appt): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="avatar" style="width:30px;height:30px;font-size:11px;flex-shrink:0;">
                                <?php if ($appt['profile_photo']): ?>
                                <img src="<?= profile_photo_url($appt['profile_photo']) ?>"
                                     style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="">
                                <?php else: ?>
                                <?= get_initials($appt['first_name'], $appt['last_name']) ?>
                                <?php endif; ?>
                            </div>
                            <span style="font-weight:500;">
                                <?= e($appt['first_name'] . ' ' . $appt['last_name']) ?>
                            </span>
                        </div>
                    </td>
                    <td><?= e($appt['service_name']) ?></td>
                    <td><?= format_date($appt['appointment_date']) ?></td>
                    <td style="color:var(--muted);"><?= format_time($appt['start_time']) ?></td>
                    <td><?= status_badge($appt['a_status']) ?></td>
                    <td><?= status_badge($appt['payment_status'] ?? 'unpaid') ?></td>
                    <td>
                        <?php if ($appt['dentist_notes']): ?>
                        <span style="font-size:11px;color:var(--n600);">
                            <i class="bi bi-journal-check"></i> Added
                        </span>
                        <?php else: ?>
                        <span style="font-size:11px;color:var(--muted);">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/dentist/appointment-detail.php?id=<?= $appt['id'] ?>"
                           class="btn-white btn-sm">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<style>
.prv-table-wrap{
    max-height:800px;
    overflow-x:auto;
    overflow-y:hidden;
}
.prv-table{
    width:100%;
    min-width:1100px;
    table-layout:fixed;
}
.prv-table thead,
.prv-table tbody tr{
    display:table;
    width:100%;
    table-layout:fixed;
}
.prv-table tbody{
    display:block;
    max-height:calc(800px - 56px);
    overflow-y:auto;
    overflow-x:hidden;
}
.prv-table thead th{
    position:sticky;
    top:0;
    z-index:2;
}
</style>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
