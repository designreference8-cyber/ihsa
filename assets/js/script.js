// Main Script
// Dynamic API Path: If in 'admin' or 'member' folder, go up one level.
const API_URL = (window.location.pathname.includes('/admin/') || window.location.pathname.includes('/member/'))
    ? '../api/'
    : 'api/';

// Theme Logic
function toggleTheme() {
    document.body.classList.toggle('dark-theme');
    const isDark = document.body.classList.contains('dark-theme');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
    updateThemeIcon();
}

function updateThemeIcon() {
    const isDark = document.body.classList.contains('dark-theme');
    const icon = isDark ? 'fa-sun' : 'fa-moon';
    document.querySelectorAll('.theme-btn i').forEach(el => {
        el.className = `fas ${icon}`;
    });
}

// Apply saved theme on load
if (localStorage.getItem('theme') === 'dark') {
    document.body.classList.add('dark-theme');
}
document.addEventListener('DOMContentLoaded', updateThemeIcon);

// Utilities
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' }).format(amount);
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

async function apiRequest(endpoint, method = 'GET', data = null) {
    const options = {
        method,
        headers: {}
    };
    if (data) {
        if (data instanceof FormData) {
            options.body = data;
        } else {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(data);
        }
    }
    try {
        const response = await fetch(`${API_URL}${endpoint}`, options);
        // Handle 500/404 explicitly if text is not JSON
        if (!response.ok) {
            const text = await response.text(); // might be html error
            console.error("Server Error:", response.status, text);
            return { success: false, message: `Server Error (${response.status})` };
        }

        const text = await response.text();
        try {
            return JSON.parse(text);
        } catch (e) {
            console.error('API Error: Invalid JSON', text);
            return { success: false, message: 'Server returned invalid data' };
        }
    } catch (error) {
        console.error('API Network Error:', error);
        return { success: false, message: 'Network error occurred' };
    }
}

// Global Barcode Generation (using separate library or simple logic for display)
// For this system we will assume 'JsBarcode' library is included in HTML for rendering.
