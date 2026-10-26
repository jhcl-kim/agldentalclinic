<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_patient();

$userId = current_user()['id'];

$stmt = db()->prepare(
    'SELECT 
    p.*, 
    s.name AS service_name, 
    a.appointment_date, 
    a.start_time, 
    a.a_status 
    FROM payments p 
    JOIN appointments a ON a.id = p.appointment_id 
    JOIN services s ON s.id = a.service_id 
    WHERE a.patient_id = ? 
    ORDER BY p.created_at DESC'
);

$stmt->execute([$userId]);
$payments = $stmt->fetchAll();

$totalPaid = array_sum(array_column(
    array_filter($payments, fn($payment) => $payment['p_status'] === 'paid'),
    'amount'
));

$page_title = 'Payment History';
$active_page = 'payments';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/patient-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <span class="topbar-title">Payment History</span>
    </div>
    <div class="top-right">
        <a href="<?= BASE_URL ?>/patient/notifications.php" class="topbar-notif <?= $active === 'notifications' ? 'active' : '' ?>" style="margin:0; display:flex; flex-direction: row; justify-content: flex-start;">
            <i class="bi bi-bell-fill" style="font-size:25px;"></i>
            <?php if ($unread_notifications > 0): ?>
            <span id="sidebarNotifBadge" class="sidebar-notif-badge" data-count="<?= $unread_notifications ?>" style="margin:0; align-self:flex-start;"></span>
            <?php endif; ?>
        </a>
        <div class="topbar-right">
            <?php require ROOT_PATH . '/assets/partials/patient-account-dropdown.php'; ?>
        </div>
    </div>
</div>

<div class="page-body">
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Total Paid</div>
                <div class="stat-val" style="font-size:20px;"><?= format_peso($totalPaid) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-label">Transactions</div>
                <div class="stat-val"><?= count($payments) ?></div>
            </div>
        </div>
    </div>

    <?php if (empty($payments)): ?>
    <div class="empty-state sk-card">
        <i class="bi bi-receipt"></i>
        <p>No payment records yet.</p>
    </div>
    <?php else: ?>
    <div class="table-wrap prv-table-wrap">
        <table class="prv-table">
            <thead>
                <tr>
                    <th>Service</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Status</th>
                    <th>Paid On</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $payment): ?>
                <tr>
                    <td style="font-weight:500;">
                        <?= e($payment['service_name']) ?>
                    </td>
                    <td>
                        <?= format_date($payment['appointment_date']) ?>
                    </td>
                    <td style="font-family:var(--font-d);font-weight:700;">
                        <?= format_peso($payment['amount']) ?>
                    </td>
                    <td>
                        <?= $payment['method'] === 'online' ? 'Online' : 'Cash' ?>
                    </td>
                    <td>
                        <?= status_badge($payment['p_status']) ?>
                    </td>
                    <td style="color:var(--muted);">
                        <?= $payment['paid_at'] ? format_date(substr($payment['paid_at'], 0, 10)) : '-' ?>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/patient/appointment-detail.php?id=<?= $payment['appointment_id'] ?>" class="btn-white btn-sm">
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
    max-height:500px;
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
    max-height:calc(500px - 56px);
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

