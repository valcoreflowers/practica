<?php
$pageTitle = 'Dashboard';
include __DIR__ . '/views/header.php';

// Incluir modelos para obtener datos reales
require_once __DIR__ . '/api/models/Project.php';
require_once __DIR__ . '/api/models/Category.php';
require_once __DIR__ . '/api/models/User.php';

try {
    $projectModel = new Project();
    $categoryModel = new Category();
    $userModel = new User();

    // Obtener estadísticas generales
    $projects = $projectModel->getAllWithStats();
    $totalProjects = count($projects);

    // Calcular estadísticas de categorías
    $allCategories = $categoryModel->getAll();
    $openTasks = 0;
    $urgentTasks = 0;
    $todayDate = date('Y-m-d');

    foreach ($allCategories as $category) {
        if (in_array($category['status'], ['not_started', 'in_progress'])) {
            $openTasks++;
        }

        // Tareas que vencen hoy
        if ($category['delivery_date'] === $todayDate && $category['status'] !== 'delivered') {
            $urgentTasks++;
        }
    }

    // Total de usuarios
    $totalUsers = count($userModel->getAll());

    // Proyectos recientes (últimos 5)
    $recentProjects = array_slice($projects, 0, 5);
} catch (Exception $e) {
    // Valores por defecto en caso de error
    $totalProjects = 0;
    $openTasks = 0;
    $totalUsers = 0;
    $urgentTasks = 0;
    $recentProjects = [];
    $error = $e->getMessage();
}
?>

<div class="container-fluid">
    <!-- Mostrar error si existe -->
    <?php if (isset($error)): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>
            Error al cargar datos: <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- KPIs con datos reales -->
    <div class="row g-3">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="text-primary fs-2"><i class="fa-solid fa-diagram-project"></i></span>
                    <div>
                        <div class="text-secondary small">Proyectos</div>
                        <div class="h4 mb-0" id="total-projects"><?= $totalProjects ?></div>
                    </div>
                    <a href="projects.php" class="ms-auto badge text-bg-primary text-decoration-none">Ver todos</a>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="text-info fs-2"><i class="fa-solid fa-list-check"></i></span>
                    <div>
                        <div class="text-secondary small">Tareas abiertas</div>
                        <div class="h4 mb-0" id="open-tasks"><?= $openTasks ?></div>
                    </div>
                    <a href="categories.php" class="ms-auto badge text-bg-info text-decoration-none">Ver tareas</a>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="text-success fs-2"><i class="fa-solid fa-users"></i></span>
                    <div>
                        <div class="text-secondary small">Miembros</div>
                        <div class="h4 mb-0" id="total-users"><?= $totalUsers ?></div>
                    </div>
                    <a href="users.php" class="ms-auto badge text-bg-success text-decoration-none">Ver usuarios</a>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="text-danger fs-2"><i class="fa-solid fa-hourglass-half"></i></span>
                    <div>
                        <div class="text-secondary small">Vencen hoy</div>
                        <div class="h4 mb-0" id="urgent-tasks"><?= $urgentTasks ?></div>
                    </div>
                    <?php if ($urgentTasks > 0): ?>
                        <span class="ms-auto badge text-bg-danger">Urgente</span>
                    <?php else: ?>
                        <span class="ms-auto badge text-bg-success">¡Bien!</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráficos y estadísticas -->
    <div class="row g-3 mt-1">
        <div class="col-12 col-lg-8">
            <!-- Últimos proyectos con datos reales -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <strong><i class="fa-solid fa-diagram-project me-2"></i>Últimos proyectos</strong>
                    <button class="btn btn-sm btn-outline-primary" onclick="refreshProjects()">
                        <i class="fa-solid fa-refresh me-1"></i>Actualizar
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table align-middle" id="projects-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Estado</th>
                                    <th>Progreso</th>
                                    <th>Semáforo</th>
                                    <th>Actualizado</th>
                                    <th class="text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentProjects)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            <i class="fa-solid fa-folder-open fs-2 d-block mb-2"></i>
                                            No hay proyectos disponibles
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentProjects as $project): ?>
                                        <?php
                                        // Calcular estado del semáforo
                                        $trafficLight = calculateTrafficLightStatus($project);
                                        $statusClass = getStatusClass($project['status']);
                                        $progressPercentage = $project['progress_percentage'] ?? 0;
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($project['id']) ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($project['name']) ?></strong>
                                                <?php if (!empty($project['description'])): ?>
                                                    <br><small class="text-muted"><?= htmlspecialchars(substr($project['description'], 0, 50)) ?>...</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge <?= $statusClass ?>"><?= ucfirst(str_replace('_', ' ', $project['status'])) ?></span>
                                            </td>
                                            <td>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar" role="progressbar" style="width: <?= $progressPercentage ?>%"></div>
                                                </div>
                                                <small class="text-muted"><?= $progressPercentage ?>%</small>
                                            </td>
                                            <td>
                                                <?= getTrafficLightBadge($trafficLight) ?>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?= formatDate($project['updated_at']) ?></small>
                                            </td>
                                            <td class="text-end">
                                                <a href="project-detail.php?id=<?= $project['id'] ?>" class="btn btn-sm btn-outline-primary" title="Ver detalles">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>
                                                <a href="project-edit.php?id=<?= $project['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Editar">
                                                    <i class="fa-solid fa-pen"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <a href="projects.php" class="btn btn-outline-primary">
                            <i class="fa-solid fa-arrow-right me-1"></i>Ver todos los proyectos
                        </a>
                        <small class="text-muted">Mostrando últimos <?= count($recentProjects) ?> de <?= $totalProjects ?></small>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <!-- Estadísticas rápidas -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white">
                    <strong><i class="fa-solid fa-chart-pie me-2"></i>Estadísticas rápidas</strong>
                </div>
                <div class="card-body">
                    <div id="quick-stats">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted">Proyectos activos:</span>
                            <span class="badge text-bg-success" id="active-projects">-</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted">Tareas completadas:</span>
                            <span class="badge text-bg-primary" id="completed-tasks">-</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted">Tareas en progreso:</span>
                            <span class="badge text-bg-warning" id="progress-tasks">-</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Tareas atrasadas:</span>
                            <span class="badge text-bg-danger" id="overdue-tasks">-</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notificaciones/Alertas -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <strong><i class="fa-solid fa-bell me-2"></i>Alertas</strong>
                </div>
                <div class="card-body">
                    <div id="alerts-container">
                        <div class="text-center text-muted py-3">
                            <i class="fa-solid fa-spinner fa-spin"></i> Cargando alertas...
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript para el dashboard -->
<script src="js/dashboard.js"></script>

<?php
// Funciones auxiliares para el dashboard
function calculateTrafficLightStatus($project)
{
    if ($project['status'] === 'delivered') return 'delivered';
    if ($project['status'] === 'completed') return 'completed';
    if ($project['status'] === 'cancelled') return 'cancelled';

    if (empty($project['delivery_date'])) return 'no_deadline';

    try {
        $today = new DateTime();
        $today->setTime(0, 0, 0); // Normalizar a medianoche

        $deliveryDate = new DateTime($project['delivery_date']);
        $deliveryDate->setTime(0, 0, 0); // Normalizar a medianoche

        $daysRemaining = $deliveryDate->diff($today)->days;
        $isOverdue = $today > $deliveryDate;

        if ($isOverdue) return 'overdue';
        if ($daysRemaining <= 3) return 'critical';
        if ($daysRemaining <= 7) return 'warning';
        return 'on_time';
    } catch (Exception $e) {
        return 'no_deadline';
    }
}

function getStatusClass($status)
{
    switch ($status) {
        case 'not_started':
            return 'text-bg-secondary';
        case 'in_progress':
            return 'text-bg-primary';
        case 'completed':
            return 'text-bg-success';
        case 'delivered':
            return 'text-bg-info';
        case 'cancelled':
            return 'text-bg-danger';
        default:
            return 'text-bg-light';
    }
}

function getTrafficLightBadge($status)
{
    switch ($status) {
        case 'on_time':
            return '<span class="badge text-bg-success"><i class="fa-solid fa-circle"></i> A tiempo</span>';
        case 'warning':
            return '<span class="badge text-bg-warning"><i class="fa-solid fa-circle"></i> Cuidado</span>';
        case 'critical':
            return '<span class="badge text-bg-danger"><i class="fa-solid fa-circle"></i> Crítico</span>';
        case 'overdue':
            return '<span class="badge text-bg-danger"><i class="fa-solid fa-exclamation-triangle"></i> Atrasado</span>';
        case 'completed':
            return '<span class="badge text-bg-success"><i class="fa-solid fa-check-circle"></i> Completado</span>';
        case 'delivered':
            return '<span class="badge text-bg-info"><i class="fa-solid fa-flag-checkered"></i> Entregado</span>';
        case 'cancelled':
            return '<span class="badge text-bg-secondary"><i class="fa-solid fa-times-circle"></i> Cancelado</span>';
        default:
            return '<span class="badge text-bg-light"><i class="fa-solid fa-minus"></i> Sin fecha</span>';
    }
}

function formatDate($date)
{
    if (empty($date)) return 'N/A';

    try {
        $dateTime = new DateTime($date);
        $now = new DateTime();
        $diff = $now->diff($dateTime);

        if ($diff->days == 0) return 'Hoy';
        if ($diff->days == 1) return 'Ayer';
        if ($diff->days < 7) return 'Hace ' . $diff->days . ' días';

        return $dateTime->format('d/m/Y');
    } catch (Exception $e) {
        return 'N/A';
    }
}
?>

<?php include __DIR__ . '/views/footer.php'; ?>