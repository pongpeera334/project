/**
 * Hospital Administration Dashboard - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {

    // Sidebar toggle
    initSidebar();

    // Animated counters
    initCounters();

    // Auto-dismiss alerts
    initAlerts();

    // Session timeout warning
    initSessionTimeout();
});

/* Sidebar Toggle */
function initSidebar() {
    const toggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (!toggle || !sidebar) return;

    toggle.addEventListener('click', function () {
        if (window.innerWidth < 992) {
            sidebar.classList.toggle('show');
            if (overlay) overlay.classList.toggle('show');
        } else {
            sidebar.classList.toggle('collapsed');
            document.body.classList.toggle('sidebar-collapsed');
        }
    });

    if (overlay) {
        overlay.addEventListener('click', function () {
            sidebar.classList.remove('show');
            overlay.classList.remove('show');
        });
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            sidebar.classList.remove('show');
            if (overlay) overlay.classList.remove('show');
        }
    });
}

/* Animated Counter */
function initCounters() {
    const counters = document.querySelectorAll('[data-counter]');
    counters.forEach(function (el) {
        const target = parseInt(el.getAttribute('data-counter'), 10);
        if (isNaN(target)) return;
        animateCounter(el, 0, target, 1200);
    });
}

function animateCounter(el, start, end, duration) {
    const range = end - start;
    if (range === 0) { el.textContent = formatNumber(end); return; }
    const step = Math.ceil(duration / Math.abs(range));
    const increment = range > 0 ? 1 : -1;
    let current = start;
    const timer = setInterval(function () {
        current += increment * Math.max(1, Math.floor(Math.abs(range) / 60));
        if ((increment > 0 && current >= end) || (increment < 0 && current <= end)) {
            current = end;
            clearInterval(timer);
        }
        el.textContent = formatNumber(current);
    }, 16);
}

function formatNumber(n) {
    return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

/* Auto-dismiss alerts */
function initAlerts() {
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const btn = alert.querySelector('.btn-close');
            if (btn) btn.click();
        }, 5000);
    });
}

/* Session Timeout */
function initSessionTimeout() {
    let idleTime = 0;
    const maxIdle = 25; // warn at 25 minutes

    const resetIdle = function () { idleTime = 0; };
    document.addEventListener('mousemove', resetIdle);
    document.addEventListener('keypress', resetIdle);
    document.addEventListener('click', resetIdle);
    document.addEventListener('scroll', resetIdle);

    setInterval(function () {
        idleTime++;
        if (idleTime === maxIdle) {
            if (confirm('คุณไม่ได้ใช้งานระบบเป็นเวลานาน ต้องการดำเนินการต่อหรือไม่?\n\nกด "ตกลง" เพื่อดำเนินการต่อ\nกด "ยกเลิก" เพื่อออกจากระบบ')) {
                idleTime = 0;
            } else {
                window.location.href = 'index.php?page=login&action=logout';
            }
        }
    }, 60000);
}

/* AJAX Helper */
function ajaxGet(url) {
    return fetch(url, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(function (r) { return r.json(); });
}

function ajaxPost(url, data) {
    return fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(data)
    }).then(function (r) { return r.json(); });
}

/* Format Thai Baht */
function formatBaht(amount) {
    const num = parseFloat(amount);
    if (isNaN(num)) return '0';
    if (num === Math.floor(num)) {
        return num.toLocaleString('th-TH');
    }
    return num.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

/* Confirm Delete */
function confirmDelete(msg) {
    return confirm(msg || 'คุณต้องการลบรายการนี้หรือไม่?');
}

/* Toast Notification */
function showToast(message, type) {
    type = type || 'success';
    const container = document.getElementById('toastContainer') || createToastContainer();
    const toast = document.createElement('div');
    toast.className = 'toast align-items-center text-white border-0 show';
    toast.style.cssText = 'background:' + (type === 'success' ? '#2E7D32' : type === 'error' ? '#B71C1C' : '#F57F17') + ';margin-bottom:8px;';
    toast.innerHTML = '<div class="d-flex"><div class="toast-body">' + message + '</div><button type="button" class="btn-close btn-close-white me-2 m-auto" onclick="this.closest(\'.toast\').remove()"></button></div>';
    container.appendChild(toast);
    setTimeout(function () { toast.remove(); }, 4000);
}

function createToastContainer() {
    const c = document.createElement('div');
    c.id = 'toastContainer';
    c.style.cssText = 'position:fixed;top:80px;right:20px;z-index:1060;';
    document.body.appendChild(c);
    return c;
}
