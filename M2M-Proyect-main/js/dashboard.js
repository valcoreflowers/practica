/**
 * Dashboard JavaScript
 * Maneja la carga dinámica de datos y actualizaciones en tiempo real
 */

class Dashboard {
    constructor() {
        this.init();
        this.loadQuickStats();
        this.loadAlerts();
        this.setupAutoRefresh();
    }

    init() {
        console.log('Dashboard inicializado');

        // Configurar tooltips de Bootstrap
        this.initTooltips();

        // Configurar eventos
        this.setupEventListeners();
    }

    initTooltips() {
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    setupEventListeners() {
        // Event listeners para botones y elementos interactivos
        document.addEventListener('click', (e) => {
            if (e.target.closest('[data-refresh]')) {
                this.refreshData(e.target.closest('[data-refresh]').dataset.refresh);
            }
        });
    }

    /**
      * Cargar estadísticas rápidas
      */
    async loadQuickStats() {
        try {
            // Usar la ruta correcta del controlador
            const response = await fetch('api/dashboard/stats');
            const data = await response.json();

            if (data.success) {
                this.updateQuickStats(data.data);
            } else {
                console.error('Error al cargar estadísticas:', data.message);
                this.showErrorInStats();
            }
        } catch (error) {
            console.error('Error en loadQuickStats:', error);
            this.showErrorInStats();
        }
    }


    updateQuickStats(stats) {
        const elements = {
            'active-projects': stats.active_projects || 0,
            'completed-tasks': stats.completed_tasks || 0,
            'progress-tasks': stats.progress_tasks || 0,
            'overdue-tasks': stats.overdue_tasks || 0
        };

        Object.entries(elements).forEach(([id, value]) => {
            const element = document.getElementById(id);
            if (element) {
                element.textContent = value;
                element.classList.add('animate__animated', 'animate__pulse');
            }
        });
    }

    showErrorInStats() {
        const statsContainer = document.getElementById('quick-stats');
        if (statsContainer) {
            statsContainer.innerHTML = `
                <div class="text-center text-muted py-3">
                    <i class="fa-solid fa-exclamation-triangle mb-2"></i><br>
                    Error al cargar estadísticas
                </div>
            `;
        }
    }

    /**
    * Cargar alertas y notificaciones
    */
    async loadAlerts() {
        try {
            // Usar la ruta correcta del controlador
            const response = await fetch('api/dashboard/alerts');
            const data = await response.json();

            if (data.success) {
                this.updateAlerts(data.data);
            } else {
                console.error('Error al cargar alertas:', data.message);
                this.showErrorInAlerts();
            }
        } catch (error) {
            console.error('Error en loadAlerts:', error);
            this.showErrorInAlerts();
        }
    }


    updateAlerts(alerts) {
        const container = document.getElementById('alerts-container');
        if (!container) return;

        if (alerts.length === 0) {
            container.innerHTML = `
                <div class="text-center text-muted py-3">
                    <i class="fa-solid fa-check-circle text-success fs-3 mb-2"></i><br>
                    No hay alertas pendientes
                </div>
            `;
            return;
        }

        const alertsHtml = alerts.map(alert => `
            <div class="alert alert-${alert.type} alert-dismissible fade show mb-2" role="alert">
                <i class="fa-solid fa-${alert.icon} me-2"></i>
                <strong>${alert.title}</strong><br>
                <small>${alert.message}</small>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `).join('');

        container.innerHTML = alertsHtml;
    }

    showErrorInAlerts() {
        const container = document.getElementById('alerts-container');
        if (container) {
            container.innerHTML = `
                <div class="text-center text-muted py-3">
                    <i class="fa-solid fa-exclamation-triangle mb-2"></i><br>
                    Error al cargar alertas
                </div>
            `;
        }
    }

    /**
     * Refrescar proyectos
     */
    async refreshProjects() {
        const button = document.querySelector('[onclick="refreshProjects()"]');
        const tbody = document.querySelector('#projects-table tbody');

        if (button) {
            button.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i>Actualizando...';
            button.disabled = true;
        }

        try {
            // Usar la ruta correcta del controlador
            const response = await fetch('api/dashboard/recent-projects');
            const data = await response.json();

            if (data.success) {
                this.updateProjectsTable(data.data);
                this.showSuccessMessage('Proyectos actualizados correctamente');
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error al refrescar proyectos:', error);
            this.showErrorMessage('Error al actualizar proyectos: ' + error.message);
        } finally {
            if (button) {
                button.innerHTML = '<i class="fa-solid fa-refresh me-1"></i>Actualizar';
                button.disabled = false;
            }
        }
    }

    updateProjectsTable(projects) {
        const tbody = document.querySelector('#projects-table tbody');
        if (!tbody) return;

        if (projects.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        <i class="fa-solid fa-folder-open fs-2 d-block mb-2"></i>
                        No hay proyectos disponibles
                    </td>
                </tr>
            `;
            return;
        }

        const rowsHtml = projects.map(project => `
            <tr class="animate__animated animate__fadeIn">
                <td>${project.id}</td>
                <td>
                    <strong>${this.escapeHtml(project.name)}</strong>
                    ${project.description ? `<br><small class="text-muted">${this.escapeHtml(project.description.substring(0, 50))}...</small>` : ''}
                </td>
                <td>
                    <span class="badge ${this.getStatusClass(project.status)}">${this.formatStatus(project.status)}</span>
                </td>
                <td>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar" role="progressbar" style="width: ${project.progress_percentage || 0}%"></div>
                    </div>
                    <small class="text-muted">${project.progress_percentage || 0}%</small>
                </td>
                <td>${this.getTrafficLightBadge(project.traffic_light_status)}</td>
                <td>
                    <small class="text-muted">${this.formatDate(project.updated_at)}</small>
                </td>
                <td class="text-end">
                    <a href="project-detail.php?id=${project.id}" class="btn btn-sm btn-outline-primary" title="Ver detalles">
                        <i class="fa-solid fa-eye"></i>
                    </a>
                    <a href="project-edit.php?id=${project.id}" class="btn btn-sm btn-outline-secondary" title="Editar">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                </td>
            </tr>
        `).join('');

        tbody.innerHTML = rowsHtml;
    }

    /**
     * Configurar auto-refresh cada 5 minutos
     */
    setupAutoRefresh() {
        setInterval(() => {
            this.loadQuickStats();
            this.loadAlerts();
        }, 300000); // 5 minutos
    }

    /**
     * Métodos de utilidad
     */
    escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function (m) { return map[m]; });
    }

    getStatusClass(status) {
        const classes = {
            'not_started': 'text-bg-secondary',
            'in_progress': 'text-bg-primary',
            'completed': 'text-bg-success',
            'delivered': 'text-bg-info',
            'cancelled': 'text-bg-danger'
        };
        return classes[status] || 'text-bg-light';
    }

    formatStatus(status) {
        const formats = {
            'not_started': 'No iniciado',
            'in_progress': 'En progreso',
            'completed': 'Completado',
            'delivered': 'Entregado',
            'cancelled': 'Cancelado'
        };
        return formats[status] || status;
    }

    getTrafficLightBadge(status) {
        const badges = {
            'on_time': '<span class="badge text-bg-success"><i class="fa-solid fa-circle"></i> A tiempo</span>',
            'warning': '<span class="badge text-bg-warning"><i class="fa-solid fa-circle"></i> Cuidado</span>',
            'critical': '<span class="badge text-bg-danger"><i class="fa-solid fa-circle"></i> Crítico</span>',
            'overdue': '<span class="badge text-bg-danger"><i class="fa-solid fa-exclamation-triangle"></i> Atrasado</span>',
            'completed': '<span class="badge text-bg-success"><i class="fa-solid fa-check-circle"></i> Completado</span>',
            'delivered': '<span class="badge text-bg-info"><i class="fa-solid fa-flag-checkered"></i> Entregado</span>',
            'cancelled': '<span class="badge text-bg-secondary"><i class="fa-solid fa-times-circle"></i> Cancelado</span>',
            'no_deadline': '<span class="badge text-bg-light"><i class="fa-solid fa-minus"></i> Sin fecha</span>'
        };
        return badges[status] || badges['no_deadline'];
    }

    formatDate(dateString) {
        if (!dateString) return 'N/A';

        try {
            const date = new Date(dateString);
            const now = new Date();
            const diffTime = Math.abs(now - date);
            const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));

            if (diffDays === 0) return 'Hoy';
            if (diffDays === 1) return 'Ayer';
            if (diffDays < 7) return `Hace ${diffDays} días`;

            return date.toLocaleDateString('es-ES');
        } catch (error) {
            return 'N/A';
        }
    }

    showSuccessMessage(message) {
        this.showToast(message, 'success');
    }

    showErrorMessage(message) {
        this.showToast(message, 'danger');
    }

    showToast(message, type = 'info') {
        // Crear toast si no existe el contenedor
        let toastContainer = document.getElementById('toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'toast-container';
            toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
            toastContainer.style.zIndex = '9999';
            document.body.appendChild(toastContainer);
        }

        const toastHtml = `
            <div class="toast align-items-center text-bg-${type} border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fa-solid fa-${type === 'success' ? 'check' : 'exclamation-triangle'} me-2"></i>
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `;

        toastContainer.insertAdjacentHTML('beforeend', toastHtml);

        const toast = new bootstrap.Toast(toastContainer.lastElementChild);
        toast.show();
    }
}

// Funciones globales para compatibilidad con HTML onclick
function refreshProjects() {
    if (window.dashboard) {
        window.dashboard.refreshProjects();
    }
}

// Inicializar dashboard cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function () {
    window.dashboard = new Dashboard();
});