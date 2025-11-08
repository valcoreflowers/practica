  // Activar tooltips si los usas
      document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));

// Toggle sidebar en desktop con persistencia
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('sidebarToggle');
    const body = document.body;
    const key = 'sidebarCollapsed';
    if (localStorage.getItem(key) === '1') {
        body.classList.add('sidebar-collapsed');
        if (btn) btn.setAttribute('aria-pressed', 'true');
    }
    if (btn) {
        btn.addEventListener('click', function () {
            const collapsed = body.classList.toggle('sidebar-collapsed');
            localStorage.setItem(key, collapsed ? '1' : '0');
            btn.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
        });
    }
});