<?php
require_once __DIR__ . '/../config/app.php';

Auth::require_admin();

$faqs = db()->query('SELECT * FROM faqs ORDER BY sort_order ASC, id ASC')->fetchAll();

$flashSuccess = get_flash('success');
$page_title = 'FAQs';
$active_page = 'faqs';

require_once ROOT_PATH . '/assets/partials/dashboard-head.php';
require_once ROOT_PATH . '/assets/partials/admin-sidebar.php';
?>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="sidebar-toggle" onclick="openSidebar()"><i class="bi bi-list"></i></button>
        <span class="topbar-title">FAQs</span>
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
        <i class="bi bi-check-circle-fill"></i> <?= e($flashSuccess) ?>
    </div>
    <?php endif; ?>

    <?php if (empty($faqs)): ?>
    <div class="empty-state sk-card">
        <i class="bi bi-question-circle"></i>
        <p>No FAQs yet.</p>
        <button class="btn-primary" onclick="openFaqModal()">Add First FAQ</button>
    </div>
    <?php else: ?>

    <div class="addfaqopenmodalbtn" style="text-align:right;">
        <button class="btn-primary" onclick="openFaqModal()" style="margin-bottom:20px; margin-left: auto; margin-right: 0;">
            <i class="bi bi-plus-circle-fill"></i> Add FAQ
        </button>
    </div>
    <div style="display:flex;flex-direction:column;gap:10px;">
        <?php foreach ($faqs as $faq): ?>
        <div class="sk-card" style="display:flex;gap:14px;align-items:flex-start;">
            <div style="flex:1;">
                <div style="font-size:14px;font-weight:600;color:var(--n800);margin-bottom:4px;">
                    <?= e($faq['question']) ?>
                </div>
                <div style="font-size:13px;color:var(--muted);line-height:1.6;">
                    <?= e(truncate($faq['answer'], 120)) ?>
                </div>
                <div style="margin-top:8px;">
                    <span class="sk-badge <?= (int) $faq['is_visible'] === 1 ? 'badge-completed' : 'badge-cancelled' ?>" style="font-size:10px;">
                        <?= (int) $faq['is_visible'] === 1 ? 'Visible' : 'Hidden' ?>
                    </span>
                    <span style="font-size:10px;color:var(--muted);margin-left:8px;">Order: <?= (int) $faq['sort_order'] ?></span>
                </div>
            </div>
            <div style="display:flex;gap:6px;flex-shrink:0;">
                <button class="btn-white btn-sm" onclick="openFaqModal(<?= $faq['id'] ?>, '<?= e(addslashes($faq['question'])) ?>', '<?= e(addslashes($faq['answer'])) ?>', <?= (int) $faq['sort_order'] ?>, <?= (int) $faq['is_visible'] ?>)">
                    <i class="bi bi-pencil-fill"></i>
                </button>
                <button class="btn-danger btn-sm" onclick="openDeleteFaq(<?= $faq['id'] ?>, '<?= e(addslashes($faq['question'])) ?>')">
                    <i class="bi bi-trash-fill"></i>
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<div class="modal fade" id="faqModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="faqModalTitle">Add FAQ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="faqError" class="alert alert-error" style="display:none;"></div>
                <div class="f-group">
                    <label class="f-label">Question *</label>
                    <input type="text" id="faqQuestion" class="f-input" placeholder="e.g. How do I book an appointment?">
                </div>
                <div class="f-group">
                    <label class="f-label">Answer *</label>
                    <textarea id="faqAnswer" class="f-textarea" rows="4" placeholder="Provide a clear answer..."></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <div class="f-group">
                            <label class="f-label">Sort Order</label>
                            <input type="number" id="faqOrder" class="f-input" value="0" min="0">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="f-group">
                            <label class="f-label">Visibility</label>
                            <select id="faqVisible" class="f-select">
                                <option value="1">Visible</option>
                                <option value="0">Hidden</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-primary btn-sm" id="faqSaveBtn" onclick="saveFaq()">
                    <i class="bi bi-floppy-fill"></i> Save
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteFaqModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete FAQ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="delFaqError" class="alert alert-error" style="display:none;"></div>
                <p style="font-size:14px;color:var(--muted);">
                    Delete: "<strong id="delFaqQuestion"></strong>"?
                    This cannot be undone.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn-danger btn-sm" id="delFaqBtn" onclick="deleteFaq()">
                    <i class="bi bi-trash-fill"></i> Delete
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let editFaqId = null;
let deleteFaqId = null;

function openFaqModal(id = null, question = '', answer = '', order = 0, visible = 1) {
    editFaqId = id;

    document.getElementById('faqModalTitle').textContent = id ? 'Edit FAQ' : 'Add FAQ';
    document.getElementById('faqQuestion').value = question;
    document.getElementById('faqAnswer').value = answer;
    document.getElementById('faqOrder').value = order;
    document.getElementById('faqVisible').value = visible;
    document.getElementById('faqError').style.display = 'none';

    new bootstrap.Modal(document.getElementById('faqModal')).show();
}

async function saveFaq() {
    const question = document.getElementById('faqQuestion').value.trim();
    const answer = document.getElementById('faqAnswer').value.trim();
    const order = document.getElementById('faqOrder').value;
    const visible = document.getElementById('faqVisible').value;
    const errorBox = document.getElementById('faqError');

    if (!question) {
        errorBox.textContent = 'Question is required.';
        errorBox.style.display = 'block';
        return;
    }

    if (!answer) {
        errorBox.textContent = 'Answer is required.';
        errorBox.style.display = 'block';
        return;
    }

    const button = document.getElementById('faqSaveBtn');
    button.disabled = true;
    button.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    const data = await ajaxPost('<?= BASE_URL ?>/api/save-faq.php', {
        faq_id: editFaqId || '',
        question,
        answer,
        sort_order: order,
        is_visible: visible
    });

    if (data.success) {
        window.location.reload();
        return;
    }

    errorBox.textContent = data.message || 'Something went wrong.';
    errorBox.style.display = 'block';
    button.disabled = false;
    button.innerHTML = '<i class="bi bi-floppy-fill"></i> Save';
}

function openDeleteFaq(id, question) {
    deleteFaqId = id;
    document.getElementById('delFaqQuestion').textContent = question;
    document.getElementById('delFaqError').style.display = 'none';

    new bootstrap.Modal(document.getElementById('deleteFaqModal')).show();
}

async function deleteFaq() {
    const button = document.getElementById('delFaqBtn');
    const errorBox = document.getElementById('delFaqError');

    button.disabled = true;

    const data = await ajaxPost('<?= BASE_URL ?>/api/delete-faq.php', { faq_id: deleteFaqId });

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
