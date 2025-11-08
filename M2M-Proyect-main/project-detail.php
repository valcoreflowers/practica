<?php

/**
 * Vista de Detalle del Proyecto
 * 
 * Página principal para gestionar un proyecto específico y sus procesos.
 * Incluye navegación jerárquica, gestión de campos personalizados y estados.
 * 
 * @author Carlos Duron
 * @version 2.0
 */

$pageTitle = 'Detalle del Proyecto';
$projectId = $_GET['id'] ?? null;

// Validar que se proporcione un ID de proyecto
if (!$projectId || !is_numeric($projectId)) {
    header('Location: projects.php');
    exit;
}

include 'views/header.php';
?>

<div class="container-fluid">
    <!-- Estado de carga inicial -->
    <div id="loadingProject" class="text-center py-5">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Cargando proyecto...</span>
        </div>
        <p class="mt-2 text-secondary">Cargando información del proyecto...</p>
    </div>

    <!-- Contenido principal del proyecto -->
    <div id="projectContent" style="display: none;">

        <!-- Header con breadcrumb y acciones -->
        <div class="d-flex justify-content-between align-items-start mb-4">
            <div class="flex-grow-1">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb" id="categoryBreadcrumb">
                        <li class="breadcrumb-item"><a href="projects.php">Proyectos</a></li>
                        <li class="breadcrumb-item active" id="projectBreadcrumb">Cargando...</li>
                    </ol>
                </nav>
                <h1 class="h3 mb-1" id="projectTitle">Cargando...</h1>
                <p class="text-secondary mb-0" id="projectDescription">Cargando descripción...</p>
            </div>

            <!-- Acciones del proyecto -->
            <div class="d-flex gap-2">
                <button class="btn btn-outline-secondary" onclick="window.history.back()">
                    <i class="fa-solid fa-arrow-left me-2"></i>Volver
                </button>
                <button class="btn btn-outline-primary" id="editProjectBtn">
                    <i class="fa-solid fa-pen me-2"></i>Editar Proyecto
                </button>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-cog"></i>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#" id="exportProjectBtn">
                                <i class="fa-solid fa-download me-2"></i>Exportar Proyecto
                            </a></li>
                        <li><a class="dropdown-item" href="#" id="duplicateProjectBtn">
                                <i class="fa-solid fa-copy me-2"></i>Duplicar Proyecto
                            </a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item text-danger" href="#" id="archiveProjectBtn">
                                <i class="fa-solid fa-archive me-2"></i>Archivar Proyecto
                            </a></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- KPIs del proyecto -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <i class="fa-solid fa-calendar-days text-primary fs-2 mb-2"></i>
                        <div class="small text-secondary">Fecha de inicio</div>
                        <div class="fw-bold" id="projectStartDate">-</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <i class="fa-solid fa-calendar-check text-success fs-2 mb-2"></i>
                        <div class="small text-secondary">Fecha de entrega</div>
                        <div class="fw-bold" id="projectDeliveryDate">-</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <i class="fa-solid fa-sitemap text-info fs-2 mb-2"></i>
                        <div class="small text-secondary">Total procesos</div>
                        <div class="fw-bold" id="projectCategoriesCount">0</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center">
                        <i class="fa-solid fa-chart-line text-warning fs-2 mb-2"></i>
                        <div class="small text-secondary">Progreso</div>
                        <div class="fw-bold">
                            <div class="progress mb-1" style="height: 8px;">
                                <div class="progress-bar" id="projectProgressBar" style="width: 0%"></div>
                            </div>
                            <span id="projectProgressText">0%</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navegación por pestañas -->
        <ul class="nav nav-tabs mb-4" id="projectTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="structure-tab" data-bs-toggle="tab" data-bs-target="#structure" type="button" role="tab">
                    <i class="fa-solid fa-sitemap me-2"></i>Estructura
                    <span class="badge text-bg-primary ms-1" id="categoriesCountBadge">0</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab">
                    <i class="fa-solid fa-chart-pie me-2"></i>Resumen
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="team-tab" data-bs-toggle="tab" data-bs-target="#team" type="button" role="tab">
                    <i class="fa-solid fa-users me-2"></i>Equipo
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="documents-tab" data-bs-toggle="tab" data-bs-target="#documents" type="button" role="tab">
                    <i class="fa-solid fa-folder-open me-2"></i>Documentos
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="activity-tab" data-bs-toggle="tab" data-bs-target="#activity" type="button" role="tab">
                    <i class="fa-solid fa-clock-rotate-left me-2"></i>Actividad
                </button>
            </li>
        </ul>

        <!-- Contenido de las pestañas -->
        <div class="tab-content" id="projectTabContent">

            <!-- Tab: Estructura del Proyecto -->
            <div class="tab-pane fade show active" id="structure" role="tabpanel">

                <!-- Vista de navegación por niveles -->
                <div id="categoryLevelsView">
                    <!-- Header de navegación -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h5 class="mb-1" id="currentLevelTitle">Procesos Principales</h5>
                            <p class="text-secondary mb-0 small" id="currentLevelDescription">
                                Organiza tu proyecto en procesos y subprocesos
                            </p>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-outline-secondary" id="backToParentBtn" style="display: none;">
                                <i class="fa-solid fa-arrow-up me-2"></i>Nivel Superior
                            </button>
                            <button class="btn btn-primary" id="addCategoryBtn">
                                <i class="fa-solid fa-plus me-2"></i>Nuevo Proceso
                            </button>
                        </div>
                    </div>

                    <!-- Estado de carga de procesos -->
                    <div id="loadingCategories" class="text-center py-4" style="display: none;">
                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                            <span class="visually-hidden">Cargando Procesos...</span>
                        </div>
                    </div>

                    <!-- Estado vacío -->
                    <div id="emptyCategoriesState" class="text-center py-5" style="display: none;">
                        <i class="fa-solid fa-sitemap text-secondary mb-3" style="font-size: 4rem; opacity: 0.3;"></i>
                        <h4 class="text-secondary">¡Comienza estructurando tu proyecto!</h4>
                        <p class="text-secondary">Crea procesos para organizar las tareas y entregables</p>
                        <div class="d-flex gap-2 justify-content-center">
                            <button class="btn btn-primary" id="createFirstCategoryBtn">
                                <i class="fa-solid fa-plus me-2"></i>Crear Primer Proceso
                            </button>
                           
                        </div>
                    </div>

                    <!-- Grid de procesos -->
                    <div id="categoriesGrid" class="row g-3"></div>
                </div>

                <!-- Vista de detalle de proceso -->
                <div id="categoryDetailView" style="display: none;">
                    <div class="row">
                        <!-- Panel principal de proceso -->
                        <div class="col-lg-8">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="mb-0" id="categoryDetailTitle">Proceso</h5>
                                        <small class="text-secondary" id="categoryDetailType">Principal</small>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-sm btn-outline-secondary" id="backToCategoriesBtn">
                                            <i class="fa-solid fa-arrow-left me-2"></i>Volver
                                        </button>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                                                <i class="fa-solid fa-cog"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="#" id="editCategoryDetailBtn">
                                                        <i class="fa-solid fa-pen me-2"></i>Editar Proceso
                                                    </a></li>
                                                <li><a class="dropdown-item" href="#" id="duplicateCategoryBtn">
                                                        <i class="fa-solid fa-copy me-2"></i>Duplicar
                                                    </a></li>
                                                <li>
                                                    <hr class="dropdown-divider">
                                                </li>
                                                <li><a class="dropdown-item text-danger" href="#" id="deleteCategoryDetailBtn">
                                                        <i class="fa-solid fa-trash me-2"></i>Eliminar
                                                    </a></li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <!-- Información del proceso -->
                                    <div id="categoryDetailInfo" class="mb-4"></div>

                                    <!-- Campos personalizados -->
                                    <div>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h6 class="mb-0">
                                                <i class="fa-solid fa-list-check me-2"></i>Campos Personalizados
                                            </h6>
                                            <button class="btn btn-sm btn-outline-primary" id="addFieldBtn">
                                                <i class="fa-solid fa-plus me-2"></i>Agregar Campo
                                            </button>
                                        </div>
                                        <div id="categoryFields"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Panel lateral -->
                        <div class="col-lg-4">
                            <!-- Estado y progreso -->
                            <div class="card border-0 shadow-sm mb-3">
                                <div class="card-header bg-white">
                                    <strong><i class="fa-solid fa-gauge me-2"></i>Estado y Progreso</strong>
                                </div>
                                <div class="card-body">
                                    <div id="categoryStatusInfo"></div>
                                    <button class="btn btn-outline-primary btn-sm w-100 mt-2" id="updateStatusBtn">
                                        <i class="fa-solid fa-edit me-2"></i>Actualizar Estado
                                    </button>
                                </div>
                            </div>

                            <!-- Subprocesos -->
                            <div class="card border-0 shadow-sm mb-3">
                                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                    <strong><i class="fa-solid fa-folder-tree me-2"></i>Subprocesos</strong>
                                    <button class="btn btn-sm btn-outline-primary" id="addSubcategoryDetailBtn">
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                </div>
                                <div class="card-body">
                                    <div id="subcategoriesList"></div>
                                </div>
                            </div>

                            <!-- Acciones rápidas -->
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white">
                                    <strong><i class="fa-solid fa-bolt me-2"></i>Acciones Rápidas</strong>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-outline-info btn-sm" id="assignUsersBtn">
                                            <i class="fa-solid fa-user-plus me-2"></i>Asignar Responsables
                                        </button>
                                        <button class="btn btn-outline-success btn-sm" id="addDeliverableBtn">
                                            <i class="fa-solid fa-file-plus me-2"></i>Agregar Entregable
                                        </button>
                                        <button class="btn btn-outline-warning btn-sm" id="addNoteBtn">
                                            <i class="fa-solid fa-note-sticky me-2"></i>Agregar Nota
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab: Resumen del Proyecto -->
            <div class="tab-pane fade" id="overview" role="tabpanel">
                <div class="row">
                    <div class="col-md-8">
                        <div class="card border-0 shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <strong><i class="fa-solid fa-chart-line me-2"></i>Progreso del Proyecto</strong>
                            </div>
                            <div class="card-body">
                                <div id="projectProgressChart">
                                    <!-- Aquí iría un gráfico de progreso -->
                                    <p class="text-secondary">Gráfico de progreso - En desarrollo</p>
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <strong><i class="fa-solid fa-traffic-light me-2"></i>Estado del proceso</strong>
                            </div>
                            <div class="card-body">
                                <div id="categoriesStatusOverview"></div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm mb-3">
                            <div class="card-header bg-white">
                                <strong><i class="fa-solid fa-info-circle me-2"></i>Información General</strong>
                            </div>
                            <div class="card-body">
                                <div id="projectOverviewInfo"></div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-white">
                                <strong><i class="fa-solid fa-bell me-2"></i>Alertas</strong>
                            </div>
                            <div class="card-body">
                                <div id="projectAlerts"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab: Equipo -->
            <div class="tab-pane fade" id="team" role="tabpanel">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <strong><i class="fa-solid fa-users me-2"></i>Miembros del Equipo</strong>
                        <button class="btn btn-primary btn-sm" id="addTeamMemberBtn">
                            <i class="fa-solid fa-user-plus me-2"></i>Agregar Miembro
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="teamMembersList">
                            <p class="text-secondary">Gestión de equipo - En desarrollo</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab: Documentos -->
            <div class="tab-pane fade" id="documents" role="tabpanel">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <strong><i class="fa-solid fa-folder-open me-2"></i>Documentos del Proyecto</strong>
                        <button class="btn btn-primary btn-sm" id="uploadDocumentBtn">
                            <i class="fa-solid fa-upload me-2"></i>Subir Documento
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="documentsList">
                            <p class="text-secondary">Gestión de documentos - En desarrollo</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab: Actividad -->
            <div class="tab-pane fade" id="activity" role="tabpanel">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <strong><i class="fa-solid fa-clock-rotate-left me-2"></i>Historial de Actividades</strong>
                    </div>
                    <div class="card-body">
                        <div id="activityTimeline">
                            <p class="text-secondary">Historial de actividades - En desarrollo</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para procesos -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="categoryModalTitle">
                    <i class="fa-solid fa-folder me-2"></i>Nuevo Proceso
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="categoryForm">
                    <input type="hidden" id="categoryId">
                    <input type="hidden" id="categoryParentId">

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Nombre del proceso *</label>
                            <input type="text" class="form-control" id="categoryName" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control" id="categoryDescription" rows="3"
                                placeholder="Describe el propósito de este proceso..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fecha de inicio</label>
                            <input type="date" class="form-control" id="categoryStartDate">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Fecha de entrega</label>
                            <input type="date" class="form-control" id="categoryDeliveryDate">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Prioridad</label>
                            <select class="form-select" id="categoryPriority">
                                <option value="low">Baja</option>
                                <option value="medium" selected>Media</option>
                                <option value="high">Alta</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Estado inicial</label>
                            <select class="form-select" id="categoryStatus">
                                <option value="not_started">No iniciado</option>
                                <option value="in_progress">En progreso</option>
                                <option value="completed">Completado</option>
                                <option value="delivered">Entregado</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="saveCategory">
                    <i class="fa-solid fa-save me-2"></i>Guardar proceso
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal para campos personalizados -->
<div class="modal fade" id="fieldModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="fieldModalTitle">
                    <i class="fa-solid fa-plus me-2"></i>Campo Personalizado
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="fieldForm">
                    <input type="hidden" id="fieldCategoryId">
                    <input type="hidden" id="fieldId">

                    <div class="mb-3">
                        <label class="form-label">Nombre del campo *</label>
                        <input type="text" class="form-control" id="fieldName" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" id="fieldDescription" rows="2"
                            placeholder="Ayuda o instrucciones para este campo..."></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tipo de campo *</label>
                        <select class="form-select" id="fieldType" required>
                            <option value="">Seleccionar tipo</option>
                            <option value="text">Texto corto</option>
                            <option value="textarea">Texto largo</option>
                            <option value="number">Número</option>
                            <option value="date">Fecha</option>
                            <option value="select">Lista desplegable</option>
                            <option value="checkbox">Casilla de verificación</option>
                        </select>
                    </div>

                    <div class="mb-3" id="fieldOptionsContainer" style="display: none;">
                        <label class="form-label">Opciones (separadas por comas)</label>
                        <input type="text" class="form-control" id="fieldOptions"
                            placeholder="Opción 1, Opción 2, Opción 3">
                        <small class="form-text text-muted">Para campos de selección</small>
                    </div>

                    <div id="fieldRequiredContainer">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="fieldRequired">
                            <label class="form-check-label" for="fieldRequired">
                                Campo obligatorio
                            </label>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="saveField">
                    <i class="fa-solid fa-save me-2"></i>Guardar Campo
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fa-solid fa-gauge me-2"></i>Actualizar Estado
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Estado</label>
                    <select class="form-select" id="newCategoryStatus">
                        <option value="not_started">No iniciado</option>
                        <option value="in_progress">En progreso</option>
                        <option value="completed">Completado</option>
                        <option value="delivered">Entregado</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Progreso (%)</label>
                    <input type="range" class="form-range" id="newCategoryProgress" min="0" max="100" value="0"
                        oninput="document.getElementById('progressValue').textContent = this.value + '%'">
                    <div class="d-flex justify-content-between">
                        <small class="text-muted">0%</small>
                        <span id="progressValue" class="fw-semibold">0%</span>
                        <small class="text-muted">100%</small>
                    </div>
                </div>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Notas</label>
                    <textarea class="form-control" id="statusNotes" rows="3"
                        placeholder="Descripción del cambio de estado..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button class="btn btn-primary" id="saveStatusBtn">
                    <i class="fa-solid fa-save me-2"></i>Guardar Cambios
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="js/project-detail.js"></script>

<?php include 'views/footer.php'; ?>