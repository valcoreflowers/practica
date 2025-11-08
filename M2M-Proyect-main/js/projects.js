/**
 * Gestor de Proyectos
 * Maneja la vista de proyectos basado en la API real del sistema
 */
class ProjectsManager {
    constructor() {
        this.projects = [];
        this.filteredProjects = [];
        this.currentView = 'grid';
        this.editingProjectId = null;
        this.init();
    }

    init() {
        this.loadProjects();
        this.bindEvents();
    }

    bindEvents() {
        // Cambio de vista
        document.getElementById('gridView').addEventListener('change', () => {
            this.currentView = 'grid';
            this.renderProjects();
        });

        document.getElementById('listView').addEventListener('change', () => {
            this.currentView = 'list';
            this.renderProjects();
        });

        // Filtros en tiempo real
        document.getElementById('searchProject').addEventListener('input', () => {
            this.filterProjects();
        });

        document.getElementById('filterStatus').addEventListener('change', () => {
            this.filterProjects();
        });

        document.getElementById('clearFilters').addEventListener('click', () => {
            this.clearFilters();
        });

        // Reset modal cuando se cierra
        document.getElementById('createProjectModal').addEventListener('hidden.bs.modal', () => {
            this.resetModal();
        });
    }

    /**
     * Cargar proyectos desde la API
     */
    async loadProjects() {
        try {
            document.getElementById('loadingProjects').style.display = 'block';

            const response = await fetch('api/projects');
            const data = await response.json();

            if (data.success) {
                this.projects = data.data || [];
                this.filteredProjects = [...this.projects];
                this.renderProjects();
            } else {
                this.showError('Error al cargar proyectos: ' + data.message);
                this.projects = [];
                this.renderProjects();
            }
        } catch (error) {
            console.error('Error loading projects:', error);
            this.showError('Error de conexión al cargar proyectos');
            this.projects = [];
            this.renderProjects();
        } finally {
            document.getElementById('loadingProjects').style.display = 'none';
        }
    }

    /**
     * Renderizar proyectos según la vista actual
     */
    renderProjects() {
        const gridContainer = document.getElementById('projectsGrid');
        const listContainer = document.getElementById('projectsList');
        const emptyState = document.getElementById('emptyState');

        if (this.filteredProjects.length === 0) {
            gridContainer.style.display = 'none';
            listContainer.style.display = 'none';
            emptyState.style.display = 'block';
            return;
        }

        emptyState.style.display = 'none';

        if (this.currentView === 'grid') {
            gridContainer.style.display = 'block';
            listContainer.style.display = 'none';
            this.renderGridView();
        } else {
            gridContainer.style.display = 'none';
            listContainer.style.display = 'block';
            this.renderListView();
        }
    }

    /**
     * Renderizar vista de grid
     */
    renderGridView() {
        const container = document.getElementById('projectsGrid');
        container.innerHTML = this.filteredProjects.map(project => `
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 class="card-title mb-0">${this.escapeHtml(project.name)}</h6>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="project-detail.php?id=${project.id}">
                                        <i class="fa-solid fa-eye me-2"></i>Ver detalles
                                    </a></li>
                                    <li><a class="dropdown-item" href="#" onclick="projectsManager.editProject(${project.id})">
                                        <i class="fa-solid fa-pen me-2"></i>Editar
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="#" onclick="projectsManager.deleteProject(${project.id})">
                                        <i class="fa-solid fa-trash me-2"></i>Eliminar
                                    </a></li>
                                </ul>
                            </div>
                        </div>
                        <p class="card-text text-secondary small mb-3">
                            ${project.description ? this.escapeHtml(project.description.substring(0, 100)) + '...' : 'Sin descripción'}
                        </p>
                        <div class="mb-2">
                            ${this.getStatusBadge(project.status)}
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-secondary">
                                <i class="fa-solid fa-calendar me-1"></i>
                                ${this.formatDate(project.created_at)}
                            </small>
                            <span class="badge bg-primary">${project.total_categories || 0} procesos</span>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    }

    /**
     * Renderizar vista de lista
     */
    renderListView() {
        const tbody = document.getElementById('projectsTableBody');
        tbody.innerHTML = this.filteredProjects.map(project => `
            <tr>
                <td><strong>#${project.id}</strong></td>
                <td>
                    <div>
                        <strong>${this.escapeHtml(project.name)}</strong>
                        ${project.description ? `<br><small class="text-secondary">${this.escapeHtml(project.description.substring(0, 50))}...</small>` : ''}
                    </div>
                </td>
                <td>
                    <small>
                        <div><strong>Inicio:</strong> ${this.formatDate(project.start_date) || 'No definida'}</div>
                        <div><strong>Entrega:</strong> ${this.formatDate(project.delivery_date) || 'No definida'}</div>
                    </small>
                </td>
                <td>${this.getStatusBadge(project.status)}</td>
                <td>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar" role="progressbar" style="width: ${project.progress_percentage || 0}%"></div>
                    </div>
                    <small class="text-muted">${project.progress_percentage || 0}%</small>
                </td>
                <td>
                    <span class="badge bg-primary">${project.total_categories || 0}</span>
                </td>
                <td class="text-end">
                    <div class="btn-group btn-group-sm">
                        <a href="project-detail.php?id=${project.id}" class="btn btn-outline-primary" title="Ver detalles">
                            <i class="fa-solid fa-eye"></i>
                        </a>
                        <button class="btn btn-outline-secondary" onclick="projectsManager.editProject(${project.id})" title="Editar">
                            <i class="fa-solid fa-pen"></i>
                        </button>
                        <button class="btn btn-outline-danger" onclick="projectsManager.deleteProject(${project.id})" title="Eliminar">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    /**
     * Guardar proyecto (crear o actualizar)
     */
    async saveProject() {
        const saveButton = document.getElementById('saveProject');
        const originalContent = saveButton.innerHTML;

        // Validar formulario
        const formData = {
            name: document.getElementById('projectName').value.trim(),
            description: document.getElementById('projectDescription').value.trim(),
            start_date: document.getElementById('projectStartDate').value,
            delivery_date: document.getElementById('projectDeliveryDate').value,
            status: document.getElementById('projectStatus').value
        };

        if (!formData.name) {
            this.showError('El nombre del proyecto es requerido');
            return;
        }

        // Mostrar loading
        saveButton.disabled = true;
        saveButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Guardando...';

        try {
            const isEditing = this.editingProjectId !== null;
            const url = isEditing ? `api/projects/${this.editingProjectId}` : 'api/projects';
            const method = isEditing ? 'PUT' : 'POST';

            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            });

            const data = await response.json();

            if (data.success) {
                this.showSuccess(isEditing ? 'Proyecto actualizado exitosamente' : 'Proyecto creado exitosamente');
                bootstrap.Modal.getInstance(document.getElementById('createProjectModal')).hide();
                this.loadProjects();
            } else {
                this.showError(data.message || 'Error al guardar el proyecto');
            }
        } catch (error) {
            console.error('Error saving project:', error);
            this.showError('Error de conexión al guardar el proyecto');
        } finally {
            saveButton.disabled = false;
            saveButton.innerHTML = originalContent;
        }
    }

    /**
     * Cargar proyecto para edición
     */
    async editProject(id) {
        try {
            const response = await fetch(`api/projects/${id}`);
            const data = await response.json();

            if (data.success) {
                const project = data.data;

                // Llenar formulario
                document.getElementById('projectId').value = project.id;
                document.getElementById('projectName').value = project.name;
                document.getElementById('projectDescription').value = project.description || '';
                document.getElementById('projectStartDate').value = project.start_date || '';
                document.getElementById('projectDeliveryDate').value = project.delivery_date || '';
                document.getElementById('projectStatus').value = project.status || 'not_started';

                // Cambiar título del modal
                document.getElementById('modalTitle').innerHTML = '<i class="fa-solid fa-pen me-2"></i>Editar Proyecto';
                document.getElementById('saveButtonText').innerHTML = '<i class="fa-solid fa-save me-2"></i>Actualizar Proyecto';

                this.editingProjectId = id;

                // Mostrar modal
                new bootstrap.Modal(document.getElementById('createProjectModal')).show();
            } else {
                this.showError('Error al cargar el proyecto');
            }
        } catch (error) {
            console.error('Error loading project for edit:', error);
            this.showError('Error de conexión al cargar el proyecto');
        }
    }

    /**
     * Eliminar proyecto
     */
    async deleteProject(id) {
        if (!confirm('¿Estás seguro de que quieres eliminar este proyecto? Esta acción no se puede deshacer.')) {
            return;
        }

        try {
            const response = await fetch(`api/projects/${id}`, {
                method: 'DELETE'
            });

            const data = await response.json();

            if (data.success) {
                this.showSuccess('Proyecto eliminado exitosamente');
                this.loadProjects();
            } else {
                this.showError(data.message || 'Error al eliminar el proyecto');
            }
        } catch (error) {
            console.error('Error deleting project:', error);
            this.showError('Error de conexión al eliminar el proyecto');
        }
    }

    /**
     * Filtrar proyectos
     */
    filterProjects() {
        const searchTerm = document.getElementById('searchProject').value.toLowerCase();
        const statusFilter = document.getElementById('filterStatus').value;

        this.filteredProjects = this.projects.filter(project => {
            const matchesSearch = project.name.toLowerCase().includes(searchTerm) ||
                (project.description && project.description.toLowerCase().includes(searchTerm));

            const matchesStatus = !statusFilter || project.status === statusFilter;

            return matchesSearch && matchesStatus;
        });

        this.renderProjects();
    }

    /**
     * Limpiar filtros
     */
    clearFilters() {
        document.getElementById('searchProject').value = '';
        document.getElementById('filterStatus').value = '';
        this.filteredProjects = [...this.projects];
        this.renderProjects();
    }

    /**
     * Reset modal
     */
    resetModal() {
        document.getElementById('projectForm').reset();
        document.getElementById('projectId').value = '';
        document.getElementById('modalTitle').innerHTML = '<i class="fa-solid fa-diagram-project me-2"></i>Nuevo Proyecto';
        document.getElementById('saveButtonText').innerHTML = '<i class="fa-solid fa-save me-2"></i>Guardar Proyecto';
        this.editingProjectId = null;
    }

    /**
     * Métodos de utilidad
     */
    escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function (m) { return map[m]; });
    }

    getStatusBadge(status) {
        const badges = {
            'not_started': '<span class="badge text-bg-secondary">No iniciado</span>',
            'in_progress': '<span class="badge text-bg-primary">En progreso</span>',
            'completed': '<span class="badge text-bg-success">Completado</span>',
            'delivered': '<span class="badge text-bg-info">Entregado</span>',
            'cancelled': '<span class="badge text-bg-danger">Cancelado</span>'
        };
        return badges[status] || '<span class="badge text-bg-light">Sin estado</span>';
    }

    formatDate(dateString) {
        if (!dateString) return null;
        try {
            return new Date(dateString).toLocaleDateString('es-ES');
        } catch (error) {
            return null;
        }
    }

    showSuccess(message) {
        if (typeof showCrudSuccess === 'function') {
            showCrudSuccess(message);
        } else {
            alert(message);
        }
    }

    showError(message) {
        if (typeof showCrudError === 'function') {
            showCrudError(message);
        } else {
            alert(message);
        }
    }
}

const categoriesStructure = [
    {
        name: "Planeación Estratégica",
        children: [
            {
                name: "Pasos de planeación estratégica",
                children: [
                    { name: "Definición de sitio" },
                    { name: "Análisis de entorno estratégico" },
                    { name: "Diseño de estrategias y líneas de acción" },
                    { name: "Implementación de la estrategia" },
                    { name: "Modelo de gobierno estratégico" },
                    { name: "Sistema de monitoreo y evaluación estratégica" },
                    { name: "Informe estratégico final" },
                    {
                        name: "Entregables",
                        children: [
                            { name: "Desglose de estructurado de trabajo" },
                            { name: "Programa Maestro" },
                            { name: "Presupuesto base" },
                            { name: "Diagrama de riesgos" },
                            { name: "Matriz de responsabilidades" },
                            { name: "Diagrama organizacional" },
                            { name: "Matriz de adquisiciones" },
                            { name: "Control integrado de cambios" },
                            { name: "Plan de direcciones del proyecto" }
                        ]
                    }
                ]
            },
            {
                name: "Evaluación del sitio",
                children: [
                    {
                        name: "El cliente no cuenta con sitio",
                        children: [
                            {
                                name: "Proceso de selección de sitio",
                                children: [
                                    {
                                        name: "Evaluación del sitio",
                                        children: [
                                            {
                                                name: "Macrolocalización",
                                                children: [
                                                    { name: "Entorno competitivo" },
                                                    { name: "Aspectos logísticos" },
                                                    { name: "Factores económicos" }
                                                ]
                                            },
                                            {
                                                name: "Microlocalización",
                                                children: [
                                                    { name: "Factores geológicos e hidrológicos" },
                                                    { name: "Condiciones topográficas" },
                                                    { name: "Regulaciones ambientales" }
                                                ]
                                            },
                                            {
                                                name: "Factores locacionales",
                                                children: [
                                                    { name: "Condiciones geológicas y topográficas" },
                                                    { name: "Análisis costo-beneficio" },
                                                    { name: "Evaluación de infraestructura" },
                                                    { name: "Vías de comunicación" },
                                                    { name: "Disponibilidad de recursos humanos" }
                                                ]
                                            },
                                            {
                                                name: "Selección de sitio",
                                                children: [
                                                    {
                                                        name: "Compra",
                                                        children: [
                                                            {
                                                                name: "Terreno",
                                                                children: [
                                                                    { name: "Informe de título y gravámenes" },
                                                                    { name: "Avalúo comercial de terreno" },
                                                                    { name: "Estudio ambiental Fase I/II" },
                                                                    { name: "Levantamiento topográfico" }
                                                                ]
                                                            },
                                                            {
                                                                name: "Edificio existente",
                                                                children: [
                                                                    { name: "Informe de condición del terreno" },
                                                                    { name: "As-Built y manuales de operación" },
                                                                    { name: "Auditoría energética y CAPEX" },
                                                                    { name: "Avalúo del inmueble" },
                                                                    { name: "Refuerzo de contrato" }
                                                                ]
                                                            },
                                                            {
                                                                name: "Build to suit",
                                                                children: [
                                                                    { name: "Estudio de viabilidad BTS" },
                                                                    { name: "Propuesta conceptual de diseño" },
                                                                    { name: "Modelo financiero BTS" },
                                                                    { name: "Term Sheet BTS" },
                                                                    { name: "Programa maestro BTS" }
                                                                ]
                                                            }
                                                        ]
                                                    },
                                                    {
                                                        name: "Renta",
                                                        children: [
                                                            {
                                                                name: "Terreno",
                                                                children: [
                                                                    { name: "Avalúo de renta de suelo" },
                                                                    { name: "Certificado de uso y de suelo" },
                                                                    { name: "Informe ambiental y riesgos" },
                                                                    { name: "Term Sheet Ground Lease" },
                                                                    { name: "Modelo de flujo de caja de renta" }
                                                                ]
                                                            },
                                                            {
                                                                name: "Edificio existente",
                                                                children: [
                                                                    { name: "Abstract de arrendamiento" },
                                                                    { name: "Inspection report" },
                                                                    { name: "Estimación de Fit-Out y OPEX" },
                                                                    { name: "Lease Comparison matrix" },
                                                                    { name: "Carta de intención (LOI)" }
                                                                ]
                                                            },
                                                            {
                                                                name: "Build to suit",
                                                                children: [
                                                                    { name: "Draft BTS lease agreement" },
                                                                    { name: "Evaluación de propuesta" },
                                                                    { name: "Diseño conceptual aprobado" },
                                                                    { name: "Modelo financiero BTS-Lease" },
                                                                    { name: "Matriz de riesgos BTS" }
                                                                ]
                                                            }
                                                        ]
                                                    }
                                                ]
                                            }
                                        ]
                                    }
                                ]
                            },
                            { name: "El cliente ya cuenta con sitio" },
                            {
                                name: "Due diligence",
                                children: [
                                    { name: "Evaluación de due diligence" },
                                    { name: "Variaciones de zonificación y aprobaciones de planes" },
                                    { name: "Análisis de costos y consideraciones de sitio" },
                                    { name: "Análisis económicos y comparativos de costos" },
                                    { name: "Servidumbre y gestión de riesgos" },
                                    { name: "Procesos de permisos y estudios ambientales" },
                                    { name: "Infraestructura y conexiones de servicios públicos" },
                                    { name: "Gestión del proyecto y comunicación" },
                                    { name: "Costos de construcción y análisis laborales" },
                                    { name: "Factibilidad de uso de suelo" },
                                    {
                                        name: "Propuestas económicas de costo de tierra",
                                        children: [
                                            {
                                                name: "Matriz de costo de alternativas de terreno",
                                                children: [
                                                    {
                                                        name: "Estudio de adquisición de tierra",
                                                        children: [
                                                            {
                                                                name: "evaluación ambiental del sitio",
                                                                children: [
                                                                    { name: "topografía" },
                                                                    { name: "Estudio de mecánica de suelo" },
                                                                    { name: "Estudio hidrológico" },
                                                                    { name: "Estudio de impacto ambiental" }
                                                                ]
                                                            },
                                                            {
                                                                name: "Caso de estudio: site selection y due diligence",
                                                                children: [
                                                                    { name: "Antecedentes" },
                                                                    { name: "Retos" },
                                                                    { name: "Estrategia" }
                                                                ]
                                                            }
                                                        ]
                                                    }
                                                ]
                                            }
                                        ]
                                    }
                                ]
                            }
                        ]
                    }
                ]
            }
        ]
    },
    {
        name: "Ejecución",
        children: [
            {
                name: "Diseño arquitectónico y de ingenierías",
                children: [
                    { name: "Etapa A: diseño preliminar y un análisis de costos" },
                    { name: "Etapa B: desarrollo de diseño de permisos" },
                    { name: "Etapa C: integración de la fase de construcción" }
                ]
            },
            {
                name: "Cost management",
                children: [
                    { name: "Estrategia de gestión de costos" },
                    { name: "Planificación de costos" },
                    { name: "Estimar los costos" },
                    { name: "Control de costos" },
                    { name: "Proyección de costo" },
                    { name: "Reportes de costos" },
                    { name: "Gestión de cambios" },
                    { name: "Control de pagos" },
                    { name: "Informe final de cierre de costos" },
                    { name: "Herramientas y formatos estándar" }
                ]
            },
            {
                name: "Adquisiciones",
                children: [
                    { name: "Fase de precalificación" },
                    { name: "Proceso de licitación" },
                    { name: "Fase posterior a la selección" }
                ]
            },
            {
                name: "Acuerdo de contratos de construcción",
                children: [
                    { name: "definición del proyecto" },
                    { name: "Anexos de contrato" },
                    { name: "adjudicación   del contrato" }
                ]
            }
        ]
    },
    {
        name: "Control y monitoreo",
        children: [
            {
                name: "Permiso de construcción",
                children: [
                    { name: "Estudio de factibilidad y viabilidad del proyecto" },
                    { name: "Gestión de permiso de uso de suelo" },
                    { name: "Licencia de construcción" },
                    { name: "DRO" },
                    { name: "Trámite de visto bueno de protección civil" },
                    { name: "Gestión de impacto ambiental (si aplica)" },
                    { name: "Permisos complementarios según el tipo de obra" },
                    { name: "Control documental y cronograma de permisos" },
                    { name: "Informe final de cumplimiento normativo" }
                ]
            },
            {
                name: "Construcción",
                children: [
                    { name: "Control y monitoreo" },
                    { name: "Control de cambios" },
                    { name: "Control y monitoreo de calidad de obra" },
                    { name: "Control y monitoreo de seguridad" }
                ]
            },
            {
                name: "Cierre de obra",
                children: [
                    { name: "Pruebas finales de desempeño" },
                    { name: "Punch list" },
                    { name: "Inspección sustancial + punch list inicial" },
                    { name: "Documentación técnica" },
                    { name: "Documentación legal administrativa" },
                    { name: "Acta de entrega final" },
                    { name: "Cierre financiero" },
                    { name: "Entrega de proyecto" },
                    { name: "Lecciones aprendidas" },
                    { name: "Reporte final" }
                ]
            }
        ]
    },
    {
        name: "Equipamiento",
        children: [
            { name: "Ocupación benéfica" },
            { name: "Desmantelamiento/embalaje" },
            { name: "Cimentaciones especiales para equipos" },
            { name: "Maquinaria para movimiento material" },
            { name: "Equipo eléctrico especial" },
            { name: "Circuito de agua caliente de calderas o sistema de vapor" },
            { name: "Circuito de aire comprimido de compresor de aire" },
            { name: "Sistema de chillers y agua helada" },
            { name: "Ósmosis inversa" },
            { name: "Traslado de equipos / migración" },
            { name: "Instalación de equipos de producción" },
            { name: "Diseño y construcción de cuartos de residuos peligroso" },
            { name: "implementación del sistema de voz y datos" },
            { name: "Mobiliario de oficinas / cocina industrial" },
            { name: "Sistema de accesos y cámaras de vigilancia" },
            { name: "Paneles solares" }
        ]
    },
    {
        name: "Cierre de proyecto",
        children: [
            { name: "Entrega substancial del proyecto" },
            { name: "Entrega de manuales" },
            { name: "Informe de comisionamiento" },
            { name: "Matriz de Garantías" },
            { name: "set final de Planos as built" },
            { name: "Cierre administrativo" },
            { name: "Reporte de cierre" },
            { name: "Lecciones aprendidas" },
            { name: "Entrega final" },
            { name: "Inauguración del proyecto" }
        ]
    }
];

function renderCategoriesTree(container, structure, prefix = '', parentIds = []) {
    container.innerHTML = '';
    structure.forEach((item, idx) => {
        const id = prefix + idx;
        const hasChildren = Array.isArray(item.children) && item.children.length > 0;

        // Crea el contenedor principal
        const wrapper = document.createElement('div');
        wrapper.style.marginLeft = (prefix.length * 12) + 'px';
        wrapper.classList.add('category-node');

        // Botón expandir/colapsar si tiene hijos
        let childContainer = document.createElement('div');
        childContainer.style.display = 'none';
        childContainer.style.marginLeft = '12px';

        if (hasChildren) {
            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'btn btn-sm btn-link p-0 me-1 toggle-btn';
            toggleBtn.innerHTML = '<i class="fa-solid fa-chevron-right"></i>';
            toggleBtn.setAttribute('aria-label', 'Desplegar');
            toggleBtn.setAttribute('aria-expanded', 'false');
            wrapper.appendChild(toggleBtn);

            toggleBtn.addEventListener('click', function () {
                if (childContainer.style.display === 'none') {
                    childContainer.style.display = 'block';
                    toggleBtn.innerHTML = '<i class="fa-solid fa-chevron-down"></i>';
                    toggleBtn.setAttribute('aria-expanded', 'true');
                } else {
                    childContainer.style.display = 'none';
                    toggleBtn.innerHTML = '<i class="fa-solid fa-chevron-right"></i>';
                    toggleBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        // Checkbox y label
        const checkbox = document.createElement('input');
        checkbox.type = 'checkbox';
        checkbox.id = 'cat_' + id;
        checkbox.setAttribute('data-name', item.name);

        const label = document.createElement('label');
        label.htmlFor = 'cat_' + id;
        label.textContent = item.name;

        wrapper.appendChild(checkbox);
        wrapper.appendChild(label);

        // Evento para seleccionar padres al marcar hijos
        checkbox.addEventListener('change', function () {
            if (checkbox.checked) {
                // Selecciona todos los padres
                parentIds.forEach(parentId => {
                    const parentCheckbox = document.getElementById('cat_' + parentId);
                    if (parentCheckbox) parentCheckbox.checked = true;
                });
            }
        });

        if (hasChildren) {
            renderCategoriesTree(childContainer, item.children, id + '_', [...parentIds, id]);
            wrapper.appendChild(childContainer);
        }

        container.appendChild(wrapper);
    });
}
// Wizard pasos
document.getElementById('nextStep').addEventListener('click', () => {
    // Validar datos del proyecto
    const name = document.getElementById('projectName').value.trim();
    if (!name) {
        projectsManager.showError('El nombre del proyecto es requerido');
        return;
    }
    // Oculta paso 1, muestra paso 2
    document.getElementById('step1').style.display = 'none';
    document.getElementById('step2').style.display = 'block';
    document.getElementById('nextStep').style.display = 'none';
    document.getElementById('saveProjectWizard').style.display = 'inline-block';
    document.getElementById('prevStep').style.display = 'inline-block';

    // Actualiza barra de pasos
    document.getElementById('step1Indicator').classList.remove('active');
    document.getElementById('step2Indicator').classList.add('active');

    // Renderiza el árbol SIEMPRE que se entra al paso 2
    const treeContainer = document.getElementById('categoriesTree');
    treeContainer.innerHTML = '';
    renderCategoriesTree(treeContainer, categoriesStructure);
});


// Botón "Anterior" para volver al paso 1
document.getElementById('prevStep').addEventListener('click', () => {
    document.getElementById('step1').style.display = 'block';
    document.getElementById('step2').style.display = 'none';
    document.getElementById('nextStep').style.display = 'inline-block';
    document.getElementById('saveProjectWizard').style.display = 'none';
    document.getElementById('prevStep').style.display = 'none';

    // Actualiza barra de pasos
    document.getElementById('step2Indicator').classList.remove('active');
    document.getElementById('step1Indicator').classList.add('active');
});

// Botón guardar proyecto + categorías
document.getElementById('saveProjectWizard').addEventListener('click', async () => {
    const formData = {
        name: document.getElementById('projectName').value.trim(),
        description: document.getElementById('projectDescription').value.trim(),
        start_date: document.getElementById('projectStartDate').value,
        delivery_date: document.getElementById('projectDeliveryDate').value,
        status: document.getElementById('projectStatus').value
    };

    // Obtén el árbol de categorías seleccionadas
    const categories = getSelectedCategories(categoriesStructure);

    if (categories.length === 0) {
        projectsManager.showError('Debes seleccionar al menos un proceso/categoría');
        return;
    }

    try {
        const response = await fetch('api/projects', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ...formData, categories })
        });
        const data = await response.json();
        if (data.success) {
            projectsManager.showSuccess('Proyecto y procesos registrados exitosamente');
            bootstrap.Modal.getInstance(document.getElementById('createProjectModal')).hide();
            projectsManager.loadProjects();
        } else {
            projectsManager.showError(data.message || 'Error al guardar el proyecto');
        }
    } catch (error) {
        projectsManager.showError('Error de conexión al guardar el proyecto');
    }
});

function getSelectedCategories(structure, prefix = '') {
    let result = [];
    structure.forEach((item, idx) => {
        const id = prefix + idx;
        const checkbox = document.getElementById('cat_' + id);
        if (checkbox && checkbox.checked) {
            let node = { name: item.name };
            if (item.children) {
                node.children = getSelectedCategories(item.children, id + '_');
            }
            result.push(node);
        } else if (item.children) {
            // Si el padre no está seleccionado pero algún hijo sí, incluir también al padre
            const selectedChildren = getSelectedCategories(item.children, id + '_');
            if (selectedChildren.length > 0) {
                let node = { name: item.name, children: selectedChildren };
                result.push(node);
            }
        }
    });
    return result;
}

// Inicializar cuando se carga la página
document.addEventListener('DOMContentLoaded', () => {
    window.projectsManager = new ProjectsManager();
});