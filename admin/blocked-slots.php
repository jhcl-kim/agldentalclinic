<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

$upcoming = db()->query(
    'SELECT
        b.*,
        u.first_name,
        u.last_name
     FROM blocked_slots b
     JOIN users u ON u.id = b.created_by
     WHERE b.blocked_date >= CURDATE()
     ORDER BY b.blocked_date ASC, b.start_time ASC'
)->fetchAll();

$past = db()->query(
    'SELECT
        b.*,
        u.first_name,
        u.last_name
     FROM blocked_slots b
     JOIN users u ON u.id = b.created_by
     WHERE b.blocked_date < CURDATE()
     ORDER BY b.blocked_date DESC
     LIMIT 20'
)->fetchAll();

$flashSuccess = get_flash('success');
$page_title = 'Blocked Slots';
$active_page = 'blocked';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/admin-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <span class="topbar-title">Blocked Slots</span>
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
    <?php if ($flashSuccess): ?>
    <div class="alert alert-success" data-auto-dismiss>
        <i class="bi bi-check-circle-fill"></i>
        <?= e($flashSuccess) ?>
    </div>
    <?php endif; ?>

    <div class="alert alert-info mb-4">
        <i class="bi bi-info-circle-fill"></i>
        Block a full day or specific time range to prevent patients from booking during that period (e.g. clinic holidays, dentist day-offs, lunch breaks).
    </div>

    <div class="sec-header">
        <span class="sec-header-title">Upcoming Blocked Dates</span>
        <button class="btn-primary" onclick="openAddModal()">
            <i class="bi bi-plus-circle-fill"></i> Block a Date
        </button>
    </div>

    <?php if (empty($upcoming)): ?>
    <div class="empty-state sk-card mb-4">
        <i class="bi bi-calendar-check"></i>
        <p>No upcoming blocked dates.</p>
    </div>
    <?php else: ?>
    <div class="table-wrap blocked-table-wrap mb-4">
        <table class="blocked-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Time Range</th>
                    <th>Reason</th>
                    <th>Blocked By</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($upcoming as $slot): ?>
                <tr>
                    <td style="font-weight:600;"><?= format_date($slot['blocked_date']) ?></td>
                    <td>
                        <?php if (!$slot['start_time']): ?>
                        <span class="sk-badge badge-cancelled">Whole Day</span>
                        <?php else: ?>
                        <?= format_time($slot['start_time']) ?> - <?= format_time($slot['end_time']) ?>
                        <?php endif; ?>
                    </td>
                    <td style="color:var(--muted);"><?= e($slot['reason'] ?: '-') ?></td>
                    <td style="color:var(--muted);"><?= e($slot['first_name'] . ' ' . $slot['last_name']) ?></td>
                    <td>
                        <button class="btn-danger btn-sm" onclick="openDeleteModal(<?= $slot['id'] ?>, '<?= format_date($slot['blocked_date']) ?>')">
                            <i class="bi bi-trash-fill"></i> Remove
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($past)): ?>
    <div class="sec-header" style="margin-top:24px;">
        <span class="sec-header-title" style="font-size:15px;color:var(--muted);">Past Blocked Dates</span>
    </div>
    <div class="table-wrap blocked-table-wrap">
        <table class="blocked-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($past as $slot): ?>
                <tr>
                    <td style="color:var(--muted);"><?= format_date($slot['blocked_date']) ?></td>
                    <td style="color:var(--muted);">
                        <?= !$slot['start_time'] ? 'Whole day' : format_time($slot['start_time']) . ' - ' . format_time($slot['end_time']) ?>
                    </td>
                    <td style="color:var(--muted);"><?= e($slot['reason'] ?: '-') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="addBlockModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-calendar-x-fill me-2"></i>Block a Date / Time</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="addError" class="alert alert-error" style="display:none;"></div>
                <div class="f-group">
                    <label class="f-label">Date *</label>
                    <input type="date" id="blockDate" class="f-input" min="<?= date('Y-m-d') ?>">
                </div>
                <div class="f-group">
                    <label class="f-label">Block Type</label>
                    <select id="blockType" class="f-select" onchange="toggleTimeFields()">
                        <option value="whole">Whole Day</option>
                        <option value="range">Specific Time Range</option>
                    </select>
                </div>
                <div id="timeFields" style="display:none;">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="f-group">
                                <label class="f-label">Start Time</label>
                                <input type="time" id="blockStart" class="f-input">
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="f-group">
                                <label class="f-label">End Time</label>
                                <input type="time" id="blockEnd" class="f-input">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="f-group">
                    <label class="f-label">Reason (optional)</label>
                    <input type="text" id="blockReason" class="f-input" placeholder="e.g. Public holiday, Dentist seminar...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-primary btn-sm" id="addBtn" onclick="saveBlock()">
                    <i class="bi bi-calendar-x-fill"></i> Block
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteBlockModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Remove Blocked Date</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="delError" class="alert alert-error" style="display:none;"></div>
                <p style="font-size:14px;color:var(--muted);">
                    Remove block for <strong id="delDateLabel"></strong>? Patients will be able to book on this date again.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-danger btn-sm" id="delBtn" onclick="deleteBlock()">
                    <i class="bi bi-trash-fill"></i> Remove
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let deleteBlockId = null;

function openAddModal() {
    document.getElementById('blockDate').value = '';
    document.getElementById('blockReason').value = '';
    document.getElementById('blockType').value = 'whole';
    document.getElementById('blockStart').value = '';
    document.getElementById('blockEnd').value = '';
    document.getElementById('addError').style.display = 'none';

    toggleTimeFields();
    new bootstrap.Modal(document.getElementById('addBlockModal')).show();
}

function toggleTimeFields() {
    const isRange = document.getElementById('blockType').value === 'range';
    document.getElementById('timeFields').style.display = isRange ? 'block' : 'none';
}

async function saveBlock() {
    const date = document.getElementById('blockDate').value;
    const type = document.getElementById('blockType').value;
    const start = document.getElementById('blockStart').value;
    const end = document.getElementById('blockEnd').value;
    const reason = document.getElementById('blockReason').value.trim();
    const errorBox = document.getElementById('addError');

    if (!date) {
        errorBox.textContent = 'Please select a date.';
        errorBox.style.display = 'block';
        return;
    }

    if (type === 'range' && (!start || !end)) {
        errorBox.textContent = 'Please select both start and end time.';
        errorBox.style.display = 'block';
        return;
    }

    if (type === 'range' && start >= end) {
        errorBox.textContent = 'End time must be after start time.';
        errorBox.style.display = 'block';
        return;
    }

    const button = document.getElementById('addBtn');
    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    const data = await ajaxPost('<?= BASE_URL ?>/api/save-blocked-slot.php', {
        blocked_date: date,
        block_type: type,
        start_time: type === 'range' ? start : '',
        end_time: type === 'range' ? end : '',
        reason
    });

    if (data.success) {
        window.location.reload();
        return;
    }

    errorBox.textContent = data.message || 'Something went wrong.';
    errorBox.style.display = 'block';
    button.disabled = false;
    button.innerHTML = '<i class="bi bi-calendar-x-fill"></i> Block';
}

function openDeleteModal(id, dateStr) {
    deleteBlockId = id;
    document.getElementById('delDateLabel').textContent = dateStr;
    document.getElementById('delError').style.display = 'none';

    new bootstrap.Modal(document.getElementById('deleteBlockModal')).show();
}

async function deleteBlock() {
    const button = document.getElementById('delBtn');
    const errorBox = document.getElementById('delError');

    button.disabled = true;

    const data = await ajaxPost('<?= BASE_URL ?>/api/delete-blocked-slot.php', {
        slot_id: deleteBlockId
    });

    if (data.success) {
        window.location.reload();
        return;
    }

    errorBox.textContent = data.message || 'Something went wrong.';
    errorBox.style.display = 'block';
    button.disabled = false;
}
</script>

<?php require_once ROOT_PATH . '/assets/partials/dashboard-foot.php'; ?>
