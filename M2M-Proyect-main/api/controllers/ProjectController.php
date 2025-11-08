<?php
include_once __DIR__ . '/../models/Project.php';
include_once __DIR__ . '/../models/Category.php';

/**
 * Controlador de Proyectos
 * Gestiona proyectos con estadísticas y progreso
 */
class ProjectController
{
    private $projectModel;
    private $categoryModel;

    public function __construct()
    {
        $this->projectModel = new Project();
        $this->categoryModel = new Category();
    }

    /**
     * Obtener todos los proyectos
     * GET /projects
     */
    public function getProjects()
    {
        try {
            $projects = $this->projectModel->getAllWithStats();

            // Agregar información de semáforos
            foreach ($projects as &$project) {
                $project['traffic_light_status'] = $this->calculateTrafficLightStatus($project);
                $project['days_remaining'] = $this->calculateDaysRemaining($project);
            }

            $this->jsonResponse(['success' => true, 'data' => $projects]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtener un proyecto específico
     * GET /projects/{id}
     */
    public function getProject($id)
    {
        try {
            $project = $this->projectModel->getById($id);
            if (!$project) {
                $this->jsonResponse(['success' => false, 'message' => 'Proyecto no encontrado'], 404);
                return;
            }

            // Agregar estadísticas detalladas
            $project['stats'] = $this->projectModel->getDetailedStats($id);
            $project['traffic_light_status'] = $this->calculateTrafficLightStatus($project);
            $project['days_remaining'] = $this->calculateDaysRemaining($project);

            $this->jsonResponse(['success' => true, 'data' => $project]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Crear nuevo proyecto
     * POST /projects
     */
    public function createProject()
    {
        try {
            $input = $this->getJsonInput();

            if (empty($input['name'])) {
                $this->jsonResponse(['success' => false, 'message' => 'El nombre es requerido'], 400);
                return;
            }

            // Valores por defecto
            $input['status'] = $input['status'] ?? 'not_started';
            $input['progress_percentage'] = $input['progress_percentage'] ?? 0.00;
            $input['priority'] = $input['priority'] ?? 'medium';

            $id = $this->projectModel->create($input);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Proyecto creado exitosamente',
                'id' => $id
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function createProjectWithCategories()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        // 1. Validar datos del proyecto
        $projectData = [
            'name' => $input['name'] ?? '',
            'description' => $input['description'] ?? '',
            'start_date' => $input['start_date'] ?? null,
            'delivery_date' => $input['delivery_date'] ?? null,
            'status' => $input['status'] ?? 'not_started'
        ];

        if (empty($projectData['name'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'El nombre del proyecto es requerido']);
            return;
        }

        // 2. Crear el proyecto
        $projectModel = new Project();
        $projectId = $projectModel->create($projectData);

        if (!$projectId) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo crear el proyecto']);
            return;
        }

        // 3. Crear categorías en cascada
        $categoryModel = new Category();

        function saveCategoriesRecursive($categories, $projectId, $parentId = null, $categoryModel)
        {
            $ids = [];
            foreach ($categories as $cat) {
                $catData = [
                    'project_id' => $projectId,
                    'parent_id' => $parentId,
                    'name' => $cat['name'],
                    'description' => $cat['description'] ?? '',
                    'status' => 'not_started'
                ];
                $catId = $categoryModel->create($catData);
                $ids[] = $catId;
                if (!empty($cat['children'])) {
                    saveCategoriesRecursive($cat['children'], $projectId, $catId, $categoryModel);
                }
            }
            return $ids;
        }

        $categories = $input['categories'] ?? [];
        if (!empty($categories)) {
            saveCategoriesRecursive($categories, $projectId, null, $categoryModel);
        }

        echo json_encode(['success' => true, 'project_id' => $projectId]);
    }

    /**
     * Actualizar proyecto
     * PUT /projects/{id}
     */
    public function updateProject($id)
    {
        try {
            $input = $this->getJsonInput();

            if (empty($input)) {
                $this->jsonResponse(['success' => false, 'message' => 'No hay datos para actualizar'], 400);
                return;
            }

            $success = $this->projectModel->update($id, $input);

            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Proyecto actualizado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo actualizar el proyecto'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Eliminar proyecto
     * DELETE /projects/{id}
     */
    public function deleteProject($id)
    {
        try {
            // Verificar si tiene categorías
            $categories = $this->categoryModel->getByProject($id);
            if (!empty($categories)) {
                $this->jsonResponse(['success' => false, 'message' => 'No se puede eliminar un proyecto que tiene categorías'], 400);
                return;
            }

            $success = $this->projectModel->delete($id);

            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Proyecto eliminado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar el proyecto'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtener categorías de un proyecto
     * GET /projects/{id}/categories
     */
    public function getProjectCategories($projectId)
    {
        try {
            if (!$this->isValidId($projectId)) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'ID de proyecto inválido'
                ]);
                return;
            }

            // Verificar que el proyecto existe
            $project = $this->projectModel->getById($projectId);
            if (!$project) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Proyecto no encontrado'
                ]);
                return;
            }

            // Obtener categorías principales con conteo de hijos
            require_once __DIR__ . '/../models/Category.php';
            $categoryModel = new Category();
            $categories = $categoryModel->getCategoriesWithChildrenCount($projectId, null);

            echo json_encode([
                'success' => true,
                'data' => $categories,
                'project' => $project,
                'count' => count($categories)
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Error al obtener categorías del proyecto: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Obtener notas del proyecto
     * GET /projects/{id}/notes
     */
    public function getNotes($id)
    {
        try {
            $notes = $this->projectModel->getNotes($id);
            $this->jsonResponse(['success' => true, 'data' => $notes]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Agregar nota al proyecto
     * POST /projects/{id}/notes
     */
    public function addNote($id)
    {
        try {
            $input = $this->getJsonInput();

            if (empty($input['note']) || empty($input['user_id'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Nota y usuario son requeridos'], 400);
                return;
            }

            $noteId = $this->projectModel->addNote(
                $id,
                $input['user_id'],
                $input['note'],
                $input['note_type'] ?? 'comment'
            );

            $this->jsonResponse([
                'success' => true,
                'message' => 'Nota agregada exitosamente',
                'id' => $noteId
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ========== MÉTODOS PRIVADOS PARA CÁLCULOS ==========

    /**
     * Calcular estado del semáforo del proyecto
     */
    private function calculateTrafficLightStatus($project)
    {
        // Estados finales
        if ($project['status'] === 'cancelled') return 'cancelled';
        if ($project['status'] === 'delivered') return 'delivered';
        if ($project['status'] === 'completed') return 'completed';

        // Sin fecha de entrega
        if (empty($project['delivery_date'])) return 'no_deadline';

        try {
            $today = new DateTime();
            $deliveryDate = new DateTime($project['delivery_date']);
            $daysRemaining = $today->diff($deliveryDate)->days;
            $isOverdue = $today > $deliveryDate;

            if ($isOverdue) return 'overdue';
            if ($daysRemaining <= 3) return 'critical';
            if ($daysRemaining <= 7) return 'warning';
            return 'on_time';
        } catch (Exception $e) {
            return 'no_deadline';
        }
    }

    /**
     * Calcular días restantes del proyecto
     */
    private function calculateDaysRemaining($project)
    {
        if (empty($project['delivery_date'])) return null;

        try {
            $today = new DateTime();
            $deliveryDate = new DateTime($project['delivery_date']);
            $diff = $today->diff($deliveryDate);

            return $today > $deliveryDate ? -$diff->days : $diff->days;
        } catch (Exception $e) {
            return null;
        }
    }

    // ========== MÉTODOS DE UTILIDAD ==========

    private function getJsonInput()
    {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }

    private function jsonResponse($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    private function isValidId($id)
    {
        return is_numeric($id) && $id > 0;
    }
}
