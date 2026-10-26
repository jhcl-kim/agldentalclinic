<!-- ── Dashboard Footer Partial ─────────────────────────── -->
</div><!-- /.dash-wrap -->
</div><!-- /.main-content -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Sidebar toggle (mobile) ──────────────────────────────
function openSidebar() {
    document.getElementById('sidebar').classList.add('open');
    document.getElementById('sidebarOverlay').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('open');
    document.body.style.overflow = '';
}

function toggleAdminAccountMenu() {
    const menu = document.getElementById('adminAccountMenu');
    if (!menu) return;

    const isOpen = menu.classList.toggle('open');
    const btn = menu.querySelector('.topbar-account-btn');
    if (btn) btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
}

function closeAdminAccountMenu() {
    const menu = document.getElementById('adminAccountMenu');
    if (!menu) return;

    menu.classList.remove('open');
    const btn = menu.querySelector('.topbar-account-btn');
    if (btn) btn.setAttribute('aria-expanded', 'false');
}

// ── Auto-dismiss alerts ──────────────────────────────────
document.querySelectorAll('.alert[data-auto-dismiss]').forEach(el => {
    setTimeout(() => {
        el.style.transition = 'opacity .5s';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 500);
    }, 4000);
});

document.addEventListener('click', (e) => {
    const menu = document.getElementById('adminAccountMenu');
    if (menu && !menu.contains(e.target)) {
        closeAdminAccountMenu();
    }
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeAdminAccountMenu();
    }
});

// ── AJAX helper ──────────────────────────────────────────
async function ajaxPost(url, data) {
    const fd = new FormData();
    // Add CSRF token
    fd.append('csrf_token', '<?= csrf_token() ?>');
    for (const [k, v] of Object.entries(data)) fd.append(k, v);

    const res = await fetch(url, {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    });
    return res.json();
}

// ── Cancel appointment modal ─────────────────────────────
let cancelApptId = null;

function openCancelModal(apptId, serviceName, dateStr) {
    cancelApptId = apptId;
    document.getElementById('cancelServiceName').textContent = serviceName;
    document.getElementById('cancelDateStr').textContent    = dateStr;
    document.getElementById('cancelReason').value           = '';
    document.getElementById('cancelError').style.display   = 'none';
    new bootstrap.Modal(document.getElementById('cancelModal')).show();
}

async function submitCancel() {
    const reason = document.getElementById('cancelReason').value.trim();
    const errEl  = document.getElementById('cancelError');

    if (!reason) {
        errEl.textContent = 'Please provide a reason for cancellation.';
        errEl.style.display = 'block';
        return;
    }

    const btn = document.getElementById('cancelSubmitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Cancelling…';

    const data = await ajaxPost('<?= BASE_URL ?>/api/cancel-appointment.php', {
        appointment_id: cancelApptId,
        reason: reason
    });

    if (data.success) {
        window.location.reload();
    } else {
        errEl.textContent = data.message || 'Something went wrong.';
        errEl.style.display = 'block';
        btn.disabled = false;
        btn.innerHTML = 'Confirm Cancellation';
    }
}
</script>

<!-- ── Cancel Appointment Modal (shared) ─────────────── -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-x-circle-fill text-danger me-2"></i>
                    Cancel Appointment
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p style="font-size:14px;color:var(--muted);margin-bottom:16px;">
                    You are about to cancel your appointment for
                    <strong id="cancelServiceName" style="color:var(--n800);"></strong>
                    on <strong id="cancelDateStr" style="color:var(--n800);"></strong>.
                </p>
                <div id="cancelError" class="alert alert-error" style="display:none;"></div>
                <div class="f-group">
                    <label class="f-label">Reason for Cancellation <span style="color:var(--danger);">*</span></label>
                    <textarea id="cancelReason" class="f-textarea"
                              placeholder="Please tell us why you need to cancel…"
                              rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-white btn-sm" data-bs-dismiss="modal">
                    Keep Appointment
                </button>
                <button type="button" class="btn-danger btn-sm" id="cancelSubmitBtn"
                        onclick="submitCancel()">
                    Confirm Cancellation
                </button>
            </div>
        </div>
    </div>
</div>

</body>
</html>
