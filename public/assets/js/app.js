const API_BASE = (() => {
    const path = window.location.pathname;
    const publicIdx = path.indexOf('/public/');

    if (publicIdx !== -1) {
        return path.substring(0, publicIdx + '/public'.length) + '/api';
    }

    // xampp rewrite: page url may omit /public/
    const dir = path.substring(0, path.lastIndexOf('/') + 1);
    if (dir !== '/') {
        return dir + 'public/api';
    }

    // artisan serve document root is public/
    return '/api';
})();

const Auth = {
    getToken() {
        return localStorage.getItem('magerwa_token');
    },

    setToken(token) {
        localStorage.setItem('magerwa_token', token);
    },

    getAdmin() {
        const raw = localStorage.getItem('magerwa_admin');
        return raw ? JSON.parse(raw) : null;
    },

    setAdmin(admin) {
        localStorage.setItem('magerwa_admin', JSON.stringify(admin));
    },

    clear() {
        localStorage.removeItem('magerwa_token');
        localStorage.removeItem('magerwa_admin');
    },

    isLoggedIn() {
        return !!this.getToken();
    },

    requireLogin(redirectTo = 'login.html') {
        if (!this.isLoggedIn()) {
            window.location.href = redirectTo;
            return false;
        }
        return true;
    }
};

async function apiRequest(endpoint, options = {}) {
    const headers = { 'Content-Type': 'application/json', ...(options.headers || {}) };

    const token = Auth.getToken();
    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    const config = { ...options, headers };

    if (config.body && typeof config.body === 'object') {
        config.body = JSON.stringify(config.body);
    }

    const url = `${API_BASE}/${endpoint}`;
    let response;

    try {
        response = await fetch(url, config);
    } catch (err) {
        throw new Error(`Network error calling ${url}. Is the server running?`);
    }

    const text = await response.text();
    let data;

    try {
        data = text ? JSON.parse(text) : {};
    } catch (err) {
        throw new Error(
            `Server error (${response.status}). Check storage/logs/laravel.log.`
        );
    }

    if (response.status === 401) {
        Auth.clear();
        window.location.href = 'login.html';
        throw new Error(data.message || 'Session expired');
    }

    return { ok: response.ok, status: response.status, data };
}

function showAlert(containerId, message, type = 'danger') {
    const el = document.getElementById(containerId);
    if (!el) return;

    el.innerHTML = `<div class="alert alert-${type} alert-magerwa alert-dismissible fade show" role="alert">
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>`;
}

function clearAlert(containerId) {
    const el = document.getElementById(containerId);
    if (el) el.innerHTML = '';
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-RW', {
        style: 'currency',
        currency: 'RWF',
        maximumFractionDigits: 0
    }).format(amount);
}

function formatDate(dateStr) {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleDateString('en-GB', {
        day: '2-digit', month: 'short', year: 'numeric'
    });
}

function buildPagination(containerId, pagination, onPageChange) {
    const el = document.getElementById(containerId);
    if (!el || !pagination) return;

    const { current_page, total_pages, total, per_page } = pagination;

    if (total === 0) {
        el.innerHTML = '';
        return;
    }

    const start = (current_page - 1) * per_page + 1;
    const end = Math.min(current_page * per_page, total);

    let pageButtons = '';
    const range = 2;
    for (let i = 1; i <= total_pages; i++) {
        if (i === 1 || i === total_pages || (i >= current_page - range && i <= current_page + range)) {
            pageButtons += `<button class="page-btn ${i === current_page ? 'active' : ''}" data-page="${i}">${i}</button>`;
        } else if (i === current_page - range - 1 || i === current_page + range + 1) {
            pageButtons += `<span class="px-1">…</span>`;
        }
    }

    el.innerHTML = `
        <span>Showing ${start}–${end} of ${total} records</span>
        <div class="page-btns">
            <button class="page-btn" data-page="${current_page - 1}" ${current_page <= 1 ? 'disabled' : ''}>Prev</button>
            ${pageButtons}
            <button class="page-btn" data-page="${current_page + 1}" ${current_page >= total_pages ? 'disabled' : ''}>Next</button>
        </div>`;

    el.querySelectorAll('.page-btn[data-page]').forEach(btn => {
        btn.addEventListener('click', () => {
            const page = parseInt(btn.dataset.page, 10);
            if (!isNaN(page) && page >= 1 && page <= total_pages) {
                onPageChange(page);
            }
        });
    });
}

function initSidebar() {
    const toggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    if (toggle && sidebar) {
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            overlay?.classList.toggle('open');
        });
    }

    if (overlay) {
        overlay.addEventListener('click', () => {
            sidebar?.classList.remove('open');
            overlay.classList.remove('open');
        });
    }

    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', async (e) => {
            e.preventDefault();
            try {
                await apiRequest('auth/logout', { method: 'POST' });
            } catch (_) {}
            Auth.clear();
            window.location.href = 'login.html';
        });
    }

    const admin = Auth.getAdmin();
    const nameEl = document.getElementById('adminName');
    if (nameEl && admin) {
        nameEl.textContent = admin.names;
    }

    const current = window.location.pathname.split('/').pop();
    document.querySelectorAll('.sidebar-nav .nav-link').forEach(link => {
        if (link.getAttribute('href') === current) {
            link.classList.add('active');
        }
    });
}

function renderEmptyState(colspan, message) {
    return `<tr><td colspan="${colspan}">
        <div class="empty-state py-4">
            <p class="mb-0">${message}</p>
        </div>
    </td></tr>`;
}

document.addEventListener('DOMContentLoaded', initSidebar);
