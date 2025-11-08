<?php
include_once __DIR__ . '/../models/Category.php';
include_once __DIR__ . '/../models/User.php';

/**
 * Controlador de Categorías
 * Gestiona categorías jerárquicas del proyecto con estados y progreso
 */
class CategoryController
{
    private $categoryModel;
    private $userModel;

    public function __construct()
    {
        $this->categoryModel = new Category();
        $this->userModel = new User();
    }

    /**
     * Obtener categorías con filtros
     * GET /categories?project_id=1&parent_id=2
     */
    public function getCategories()
    {
        try {
            $projectId = $_GET['project_id'] ?? null;
            $parentId = $_GET['parent_id'] ?? null;

            if (!$projectId) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'project_id es requerido'
                ]);
                return;
            }

            // Usar el nuevo método que incluye conteo de hijos
            $categories = $this->categoryModel->getCategoriesWithChildrenCount($projectId, $parentId);

            echo json_encode([
                'success' => true,
                'data' => $categories,
                'count' => count($categories)
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Error al obtener categorías: ' . $e->getMessage()
            ]);
        }
    }


    /**
     * Obtener una categoría específica
     * GET /categories/{id}
     */
    public function getCategory($id)
    {
        error_log("[CategoryController] getCategory id=$id");
        if (!$this->isValidId($id)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID inválido']);
            return;
        }
        $category = method_exists($this->categoryModel, 'getCategoryWithCounts')
            ? $this->categoryModel->getCategoryWithCounts($id)
            : $this->categoryModel->getCategoryWithChildrenCount($id); // por si ya tenías ese nombre
        if (!$category) {
            // Fallback simple
            $fallback = $this->categoryModel->getById($id);
            if ($fallback) {
                $fallback['children_count'] = $fallback['children_count'] ?? 0;
                $fallback['fields_count'] = $fallback['fields_count'] ?? 0;
                $category = $fallback;
            }
        }
        if (!$category) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Categoría no encontrada']);
            return;
        }
        echo json_encode(['success' => true, 'data' => $category]);
    }

    /**
     * Crear nueva categoría
     * POST /categories
     */
    public function createCategory()
    {
        try {
            $input = $this->getJsonInput();

            // Validaciones básicas
            if (empty($input['name']) || empty($input['project_id'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Nombre y proyecto son requeridos'], 400);
                return;
            }

            // Valores por defecto
            $input['status'] = $input['status'] ?? 'not_started';
            $input['progress_percentage'] = $input['progress_percentage'] ?? 0.00;
            $input['priority'] = $input['priority'] ?? 'medium';

            $id = $this->categoryModel->create($input);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Categoría creada exitosamente',
                'id' => $id
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Actualizar categoría
     * PUT /categories/{id}
     */
    public function updateCategory($id)
    {
        try {
            $input = $this->getJsonInput();

            if (empty($input)) {
                $this->jsonResponse(['success' => false, 'message' => 'No hay datos para actualizar'], 400);
                return;
            }

            $success = $this->categoryModel->update($id, $input);

            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Categoría actualizada exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo actualizar la categoría'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Eliminar categoría
     * DELETE /categories/{id}
     */
    public function deleteCategory($id)
    {
        try {
            // Verificar si tiene subcategorías
            $subcategories = $this->categoryModel->getSubcategories($id);
            if (!empty($subcategories)) {
                $this->jsonResponse(['success' => false, 'message' => 'No se puede eliminar una categoría que tiene subcategorías'], 400);
                return;
            }

            $success = $this->categoryModel->delete($id);

            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Categoría eliminada exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar la categoría'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Actualizar estado de categoría
     * PUT /categories/{id}/status
     */
    public function updateStatus($id)
    {
        try {
            $input = $this->getJsonInput();

            if (empty($input['status'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Estado es requerido'], 400);
                return;
            }

            // Validar estado
            $validStatuses = ['not_started', 'in_progress', 'completed', 'delivered'];
            if (!in_array($input['status'], $validStatuses)) {
                $this->jsonResponse(['success' => false, 'message' => 'Estado no válido'], 400);
                return;
            }

            $updateData = ['status' => $input['status']];

            // Actualizar fechas automáticamente según el estado
            if ($input['status'] === 'completed') {
                $updateData['completed_date'] = date('Y-m-d H:i:s');
                $updateData['progress_percentage'] = 100.00;
            } elseif ($input['status'] === 'delivered') {
                $updateData['delivered_date'] = date('Y-m-d H:i:s');
                $updateData['progress_percentage'] = 100.00;

                // Si no tiene fecha de completado, agregarla
                $current = $this->categoryModel->getById($id);
                if (empty($current['completed_date'])) {
                    $updateData['completed_date'] = date('Y-m-d H:i:s');
                }
            }

            // Agregar progreso si se proporciona
            if (isset($input['progress_percentage'])) {
                $updateData['progress_percentage'] = $input['progress_percentage'];
            }

            $result = $this->categoryModel->update($id, $updateData);

            if ($result) {
                $this->jsonResponse(['success' => true, 'message' => 'Estado actualizado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'Error al actualizar el estado'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Asignar usuario a categoría
     * POST /categories/{id}/assign-user
     */
    public function assignUser($categoryId)
    {
        try {
            $input = $this->getJsonInput();

            if (empty($input['user_id'])) {
                $this->jsonResponse(['success' => false, 'message' => 'ID de usuario es requerido'], 400);
                return;
            }

            $success = $this->categoryModel->assignUser($categoryId, $input['user_id']);

            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Usuario asignado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo asignar el usuario'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Remover usuario de categoría
     * DELETE /categories/{id}/remove-user/{userId}
     */
    public function removeUser($categoryId, $userId)
    {
        try {
            $success = $this->categoryModel->removeUser($categoryId, $userId);

            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Usuario removido exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo remover el usuario'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtener notas de una categoría
     * GET /categories/{id}/notes
     */
    public function getNotes($id)
    {
        try {
            $notes = $this->categoryModel->getNotes($id);
            $this->jsonResponse(['success' => true, 'data' => $notes]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Agregar nota a categoría
     * POST /categories/{id}/notes
     */
    public function addNote($id)
    {
        try {
            $input = $this->getJsonInput();

            if (empty($input['note']) || empty($input['user_id'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Nota y usuario son requeridos'], 400);
                return;
            }

            $noteId = $this->categoryModel->addNote(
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

    /**
     * Obtener entregables de una categoría
     * GET /categories/{id}/deliverables
     */
    public function getDeliverables($id)
    {
        try {
            $deliverables = $this->categoryModel->getDeliverables($id);
            $this->jsonResponse(['success' => true, 'data' => $deliverables]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Agregar entregable a categoría
     * POST /categories/{id}/deliverables
     */
    public function addDeliverable($id)
    {
        try {
            $input = $this->getJsonInput();

            if (empty($input['name']) || empty($input['uploaded_by'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Nombre y usuario son requeridos'], 400);
                return;
            }

            $input['category_id'] = $id;
            $input['is_final_deliverable'] = $input['is_final_deliverable'] ?? 0;

            $deliverableId = $this->categoryModel->addDeliverable($input);

            $this->jsonResponse([
                'success' => true,
                'message' => 'Entregable agregado exitosamente',
                'id' => $deliverableId
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ========== MÉTODOS PRIVADOS PARA CÁLCULOS ==========

    /**
     * Calcular estado del semáforo basado en fechas y estado
     */
    private function calculateTrafficLightStatus($category)
    {
        // Estados finales
        if ($category['status'] === 'delivered') return 'delivered';
        if ($category['status'] === 'completed') return 'completed';

        // Sin fecha de entrega
        if (empty($category['delivery_date'])) return 'no_deadline';

        try {
            $today = new DateTime();
            $deliveryDate = new DateTime($category['delivery_date']);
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
     * Calcular días restantes hasta la fecha de entrega
     */
    private function calculateDaysRemaining($category)
    {
        if (empty($category['delivery_date'])) return null;

        try {
            $today = new DateTime();
            $deliveryDate = new DateTime($category['delivery_date']);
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
