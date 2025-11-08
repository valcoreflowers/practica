<?php
$pageTitle = 'Proyectos';
include 'views/header.php';
?>

<div class="container-fluid">
    <!-- Header con botón de crear -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fa-solid fa-diagram-project me-2 text-primary"></i>Proyectos</h1>
            <p class="text-secondary mb-0">Gestiona todos tus proyectos desde aquí</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createProjectModal">
            <i class="fa-solid fa-plus me-2"></i>Nuevo Proyecto
        </button>
    </div>

    <!-- Filtros -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Buscar proyecto</label>
                    <input type="text" class="form-control" id="searchProject" placeholder="Nombre del proyecto...">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Estado</label>
                    <select class="form-select" id="filterStatus">
                        <option value="">Todos los estados</option>
                        <option value="not_started">No iniciado</option>
                        <option value="in_progress">En progreso</option>
                        <option value="completed">Completado</option>
                        <option value="delivered">Entregado</option>
                        <option value="cancelled">Cancelado</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button class="btn btn-outline-secondary w-100" id="clearFilters">
                        <i class="fa-solid fa-filter-circle-xmark me-2"></i>Limpiar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Lista de proyectos -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <strong><i class="fa-solid fa-list me-2"></i>Lista de Proyectos</strong>
                <div class="btn-group btn-group-sm" role="group">
                    <input type="radio" class="btn-check" name="viewMode" id="gridView" checked>
                    <label class="btn btn-outline-secondary" for="gridView"><i class="fa-solid fa-grip"></i></label>
                    <input type="radio" class="btn-check" name="viewMode" id="listView">
                    <label class="btn btn-outline-secondary" for="listView"><i class="fa-solid fa-list"></i></label>
                </div>
            </div>
        </div>
        <div class="card-body">
            <!-- Loading state -->
            <div id="loadingProjects" class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Cargando...</span>
                </div>
                <p class="mt-2 text-secondary">Cargando proyectos...</p>
            </div>

            <!-- Grid View -->
            <div id="projectsGrid" class="row g-3" style="display: none;">
                <!-- Los proyectos se cargarán aquí dinámicamente -->
            </div>

            <!-- List View -->
            <div id="projectsList" style="display: none;">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Proyecto</th>
                                <th>Fechas</th>
                                <th>Estado</th>
                                <th>Progreso</th>
                                <th>Procesos</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="projectsTableBody">
                            <!-- Los proyectos se cargarán aquí dinámicamente -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Empty state -->
            <div id="emptyState" class="text-center py-5" style="display: none;">
                <i class="fa-solid fa-diagram-project text-secondary mb-3" style="font-size: 4rem; opacity: 0.3;"></i>
                <h4 class="text-secondary">No hay proyectos</h4>
                <p class="text-secondary">Comienza creando tu primer proyecto</p>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createProjectModal">
                    <i class="fa-solid fa-plus me-2"></i>Crear Proyecto
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para crear/editar proyecto tipo wizard -->
<div class="modal fade" id="createProjectModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">
                    <i class="fa-solid fa-diagram-project me-2"></i>Nuevo Proyecto
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- barra de pasos -->
                <div class="mb-4">
                    <ul class="nav nav-pills justify-content-center" id="wizardSteps">
                        <li class="nav-item">
                            <span class="nav-link active" id="step1Indicator">1. Datos del proyecto</span>
                        </li>
                        <li class="nav-item">
                            <span class="nav-link" id="step2Indicator">2. Estructura de procesos</span>
                        </li>
                    </ul>
                </div>
                <!-- Paso 1: Datos del proyecto -->
                <div id="step1">
                    <form id="projectForm">
                        <input type="hidden" id="projectId">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Nombre del proyecto *</label>
                                <input type="text" class="form-control" id="projectName" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Descripción</label>
                                <textarea class="form-control" id="projectDescription" rows="3"
                                    placeholder="Describe el objetivo del proyecto..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Fecha de inicio</label>
                                <input type="date" class="form-control" id="projectStartDate">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Fecha de entrega</label>
                                <input type="date" class="form-control" id="projectDeliveryDate">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Estado</label>
                                <select class="form-select" id="projectStatus">
                                    <option value="not_started">No iniciado</option>
                                    <option value="in_progress">En progreso</option>
                                    <option value="completed">Completado</option>
                                    <option value="delivered">Entregado</option>
                                    <option value="cancelled">Cancelado</option>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
                <!-- Paso 2: Selección de procesos/categorías -->
                <div id="step2" style="display:none;">
                    <h6>Selecciona los procesos y subprocesos del proyecto:</h6>
                    <div id="categoriesTree">
                        <!-- Aquí se renderiza el árbol de procesos con checkboxes -->
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-outline-secondary" id="prevStep" style="display:none;">
                    <i class="fa-solid fa-arrow-left me-2"></i>Anterior
                </button>
                <button type="button" class="btn btn-primary" id="nextStep">
                    Siguiente
                </button>
                <button type="button" class="btn btn-success" id="saveProjectWizard" style="display:none;">
                    Guardar Proyecto
                </button>
            </div>
        </div>
    </div>
</div>

<script src="js/projects.js"></script>

<?php include 'views/footer.php'; ?>