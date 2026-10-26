//Modal helpers
const _modals = {};
function getModal(id) {
    return _modals[id] || (_modals[id] = new bootstrap.Modal(document.getElementById(id)));
}

function openModal(id) {
    ['loginModal', 'registerModal'].forEach(m => {
        if (document.getElementById(m).classList.contains('show')) getModal(m).hide();
    });
    setTimeout(() => getModal(id).show(), 50);
}

function switchModal(from, to) {
    getModal(from).hide();
    setTimeout(() => getModal(to).show(), 300);
}

//Alert helpers
function showAlert(id, type, msg) {
    const el = document.getElementById(id);
    el.className = 'alert-modal ' + type;
    el.textContent = msg;
    el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function clearAlert(id) {
    const el = document.getElementById(id);
    el.className = 'alert-modal';
    el.textContent = '';
}

//Password toggle
function togglePass(id, btn) {
    const inp = document.getElementById(id);
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    btn.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
}

//Login
async function submitLogin(e) {
    e.preventDefault();
    clearAlert('loginAlert');
    const btn = document.getElementById('loginBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Logging in…';

    const fd = new FormData(document.getElementById('loginForm'));

    try {
        const res = await fetch(`${AppConfig.baseUrl}/auth/login.php`, {
            method: 'POST', body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();

        if (data.success) {
            btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Success!';
            window.location.href = data.redirect;
        } else {
            showAlert('loginAlert', 'error', data.message);
            document.getElementById('loginPass').value = '';
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-box-arrow-in-right"></i> Log In';
        }
    } catch (err) {
        showAlert('loginAlert', 'error', 'Something went wrong. Please try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-box-arrow-in-right"></i> Log In';
    }
}

//Register
async function submitRegister(e) {
    e.preventDefault();
    clearAlert('registerAlert');

    const p1 = document.getElementById('regPass').value;
    const p2 = document.getElementById('regPassConf').value;
    if (p1 !== p2) { showAlert('registerAlert', 'error', 'Passwords do not match.'); return; }

    const btn = document.getElementById('registerBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Creating account…';

    const fd = new FormData(document.getElementById('registerForm'));

    try {
        const res = await fetch(`${AppConfig.baseUrl}/auth/register.php`, {
            method: 'POST', body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();

        if (data.success) {
            showAlert('registerAlert', 'success', data.message);
            document.getElementById('registerForm').reset();
            btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Account Created!';
        } else {
            showAlert('registerAlert', 'error', data.message);
            document.getElementById('regPass').value = '';
            document.getElementById('regPassConf').value = '';
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-person-plus-fill"></i> Create Account';
        }
    } catch (err) {
        showAlert('registerAlert', 'error', 'Something went wrong. Please try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-person-plus-fill"></i> Create Account';
    }
}

//Google OAuth
function googleLogin() {
    window.open(`${AppConfig.baseUrl}/auth/google-redirect.php`, '_blank', 'width=520,height=600');
    window.addEventListener('message', function handler(e) {
        if (e.data?.type === 'google_auth_success') {
            window.removeEventListener('message', handler);
            window.location.href = e.data.redirect;
        }
        if (e.data?.type === 'google_auth_error') {
            window.removeEventListener('message', handler);
            showAlert('loginAlert', 'error', e.data.message);
        }
    });
}

//FAQ accordion
function toggleHFaq(el) {
    const item = el.closest('.ffaq-item');
    const isOpen = item.classList.contains('open');
    document.querySelectorAll('.ffaq-item.open').forEach(i => i.classList.remove('open'));
    if (!isOpen) item.classList.add('open');
}

//Navbar scroll effect
window.addEventListener('scroll', () =>
    document.getElementById('mainNav').classList.toggle('scrolled', scrollY > 20)
);

//Scroll reveal
const ro = new IntersectionObserver(entries => {
    entries.forEach(e => {
        if (e.isIntersecting) { e.target.classList.add('visible'); ro.unobserve(e.target); }
    });
}, { threshold: 0.12 });
document.querySelectorAll('.reveal').forEach(el => ro.observe(el));

//Auto-open modal from PHP flash
if (AppConfig.openModal) {
    document.addEventListener('DOMContentLoaded', () => openModal(`${AppConfig.openModal}Modal`));
}

// ── Notification System ──
let notifLoading = false;

async function loadNotifications(unreadOnly = true) {
    if (notifLoading) return;
    notifLoading = true;
    
    try {
        const url = `${AppConfig.baseUrl}/api/get-notifications.php?limit=10&unread_only=${unreadOnly}`;
        const res = await fetch(url);
        const data = await res.json();
        
        const badge = document.getElementById('notifBadge');
        const list = document.getElementById('notifList');
        
        badge.textContent = data.unread_count || 0;
        badge.style.display = (data.unread_count > 0) ? 'flex' : 'none';
        
        if (data.notifications && data.notifications.length) {
            list.innerHTML = data.notifications.map(notif => `
                <div class="notif-item ${!notif.is_read ? 'unread' : ''}" onclick="markSingleRead(${notif.id})">
                    <div class="notif-title">${notif.title}</div>
                    <div class="notif-message">${notif.message}</div>
                    <div class="notif-time">${new Date(notif.created_at).toLocaleString()}</div>
                </div>
            `).join('');
        } else {
            list.innerHTML = '<div style="padding:20px; text-align:center; color:#999;">No notifications</div>';
        }
    } catch (err) {
        console.error('Notifications load error:', err);
    } finally {
        notifLoading = false;
    }
}

function toggleNotifications() {
    const dropdown = document.getElementById('notifDropdown');
    const isOpen = dropdown.style.display !== 'none';
    
    if (isOpen) {
        dropdown.style.display = 'none';
    } else {
        dropdown.style.display = 'block';
        loadNotifications(true); // Load unread first
    }
}

function toggleAdminAccountMenu() {
    const menu = document.getElementById('adminAccountMenu');
    menu.classList.toggle('open');
    
    // Auto-close on outside click
    document.addEventListener('click', (e) => {
        if (!menu.contains(e.target)) {
            menu.classList.remove('open');
        }
    });
}

async function markAllRead() {
    try {
        const res = await fetch(`${AppConfig.baseUrl}/api/mark-read.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'all=1'
        });
        const data = await res.json();
        if (data.success) {
            loadNotifications(false); // Reload all
            document.getElementById('notifBadge').style.display = 'none';
        }
    } catch (err) {
        console.error('Mark all read error:', err);
    }
}

async function markSingleRead(id) {
    try {
        const res = await fetch(`${AppConfig.baseUrl}/api/mark-read.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}`
        });
        await res.json();
        loadNotifications(true);
    } catch (err) {
        console.error('Mark read error:', err);
    }
}

// Init notifications on dashboard pages (sidebar present)
if (document.getElementById('sidebar')) {
    document.addEventListener('DOMContentLoaded', () => {
        // Auto-hide dropdown on outside click
        document.addEventListener('click', (e) => {
            const dropdown = document.getElementById('notifDropdown');
            const bell = document.getElementById('notifBell');
            if (dropdown && bell && !dropdown.contains(e.target) && !bell.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });
    });
}

