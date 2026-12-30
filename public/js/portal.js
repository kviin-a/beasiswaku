const sidebar = document.getElementById('app-sidebar');
const backdrop = document.getElementById('sidebar-backdrop');
const toggle = document.getElementById('sidebar-toggle');
const close = document.getElementById('sidebar-close');

function setSidebarOpen(isOpen) {
    if (!sidebar || !backdrop || !toggle) {
        return;
    }

    sidebar.classList.toggle('is-open', isOpen);
    backdrop.hidden = !isOpen;
    toggle.setAttribute('aria-expanded', String(isOpen));
}

if (toggle) {
    toggle.addEventListener('click', () => setSidebarOpen(true));
}

if (close) {
    close.addEventListener('click', () => setSidebarOpen(false));
}

if (backdrop) {
    backdrop.addEventListener('click', () => setSidebarOpen(false));
}
