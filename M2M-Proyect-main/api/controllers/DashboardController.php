<?php

require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/User.php';

class DashboardController
{

    public function getStats()
    {
        try {
            $projectModel = new Project();
            $categoryModel = new Category();

            // Obtener todos los proyectos y categorías
            $projects = $projectModel->getAll();
            $categories = $categoryModel->getAll();

            // Calcular estadísticas
            $activeProjects = 0;
            $completedTasks = 0;
            $progressTasks = 0;
            $overdueTasks = 0;

            // Contar proyectos activos
            foreach ($projects as $project) {
                if (in_array($project['status'], ['not_started', 'in_progress'])) {
                    $activeProjects++;
                }
            }

            // Contar tareas por estado
            $today = new DateTime();
            foreach ($categories as $category) {
                switch ($category['status']) {
                    case 'completed':
                    case 'delivered':
                        $completedTasks++;
                        break;
                    case 'in_progress':
                        $progressTasks++;
                        break;
                }

                // Verificar si está atrasada
                if (
                    !empty($category['delivery_date']) &&
                    !in_array($category['status'], ['delivered', 'completed'])
                ) {
                    try {
                        $deliveryDate = new DateTime($category['delivery_date']);
                        if ($today > $deliveryDate) {
                            $overdueTasks++;
                        }
                    } catch (Exception $e) {
                        // Ignorar fechas inválidas
                    }
                }
            }

            $stats = [
                'active_projects' => $activeProjects,
                'completed_tasks' => $completedTasks,
                'progress_tasks' => $progressTasks,
                'overdue_tasks' => $overdueTasks,
                'total_projects' => count($projects),
                'total_categories' => count($categories)
            ];

            echo json_encode([
                'success' => true,
                'data' => $stats
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function getAlerts()
    {
        try {
            $categoryModel = new Category();
            $alerts = [];
            $today = new DateTime();
            $today->setTime(0, 0, 0);

            // Obtener categorías que vencen pronto
            $categories = $categoryModel->getAll();

            foreach ($categories as $category) {
                if (
                    empty($category['delivery_date']) ||
                    in_array($category['status'], ['completed', 'delivered'])
                ) {
                    continue;
                }

                try {
                    $deliveryDate = new DateTime($category['delivery_date']);
                    $deliveryDate->setTime(0, 0, 0); // Normalizar a medianoche

                    $daysRemaining = $deliveryDate->diff($today)->days;
                    $isOverdue = $today > $deliveryDate;

                    if ($isOverdue) {
                        $alerts[] = [
                            'type' => 'danger',
                            'icon' => 'exclamation-triangle',
                            'title' => 'Tarea atrasada',
                            'message' => "La tarea '{$category['name']}' está atrasada por {$daysRemaining} días"
                        ];
                    } elseif ($daysRemaining == 0) {
                        $alerts[] = [
                            'type' => 'warning',
                            'icon' => 'clock',
                            'title' => 'Tarea por vencer',
                            'message' => "La tarea '{$category['name']}' vence hoy"
                        ];
                    } elseif ($daysRemaining == 1) {
                        $alerts[] = [
                            'type' => 'warning',
                            'icon' => 'clock',
                            'title' => 'Tarea por vencer',
                            'message' => "La tarea '{$category['name']}' vence mañana"
                        ];
                    } elseif ($daysRemaining <= 3) {
                        $alerts[] = [
                            'type' => 'info',
                            'icon' => 'info-circle',
                            'title' => 'Próximo vencimiento',
                            'message' => "La tarea '{$category['name']}' vence en {$daysRemaining} días"
                        ];
                    }
                } catch (Exception $e) {
                    // Ignorar fechas inválidas
                }
            }

            // Limitar a las 5 alertas más importantes
            $alerts = array_slice($alerts, 0, 5);

            echo json_encode([
                'success' => true,
                'data' => $alerts
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    public function getRecentProjects()
    {
        try {
            $projectModel = new Project();
            $projects = $projectModel->getAllWithStats();

            // Tomar solo los últimos 5 proyectos
            $recentProjects = array_slice($projects, 0, 5);

            // Agregar información de semáforo
            foreach ($recentProjects as &$project) {
                $project['traffic_light_status'] = $this->calculateTrafficLightStatus($project);
            }

            echo json_encode([
                'success' => true,
                'data' => $recentProjects
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    private function calculateTrafficLightStatus($project)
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
}
