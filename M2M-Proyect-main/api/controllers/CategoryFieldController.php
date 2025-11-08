<?php
include_once __DIR__ . '/../models/CategoryField.php';

/**
 * Controlador de Campos de Categoría
 * Gestiona campos personalizados para categorías
 */
class CategoryFieldController
{
    private $categoryFieldModel;

    public function __construct()
    {
        $this->categoryFieldModel = new CategoryField();
    }

    /**
     * Obtener todos los campos
     * GET /category-fields
     */
    public function getFields()
    {
        try {
            $fields = $this->categoryFieldModel->getAllWithUsage();
            $this->jsonResponse(['success' => true, 'data' => $fields]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtener campos de una categoría específica
     * GET /categories/{id}/fields
     */
    public function getFieldsByCategory($categoryId)
    {
        try {
            $fields = $this->categoryFieldModel->getFieldsWithValues($categoryId);
            $this->jsonResponse(['success' => true, 'data' => $fields]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Crear nuevo campo
     * POST /category-fields
     */
    public function createField()
    {
        try {
            $input = $this->getJsonInput();

            if (empty($input['name']) || empty($input['field_type'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Nombre y tipo de campo son requeridos'], 400);
                return;
            }

            // Validar tipo de campo
            $validTypes = ['text', 'number', 'date', 'file'];
            if (!in_array($input['field_type'], $validTypes)) {
                $this->jsonResponse(['success' => false, 'message' => 'Tipo de campo no válido'], 400);
                return;
            }

            $id = $this->categoryFieldModel->create($input);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Campo creado exitosamente',
                'id' => $id
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Eliminar campo
     * DELETE /category-fields/{id}
     */
    public function deleteField($id)
    {
        try {
            // Verificar si el campo está siendo usado
            if ($this->categoryFieldModel->isFieldInUse($id)) {
                $this->jsonResponse(['success' => false, 'message' => 'No se puede eliminar el campo porque está siendo usado'], 400);
                return;
            }

            $success = $this->categoryFieldModel->delete($id);

            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Campo eliminado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar el campo'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Guardar valor de campo para una categoría
     * POST /category-fields/save-value
     */
    public function saveFieldValue()
    {
        try {
            $input = $this->getJsonInput();

            if (empty($input['category_id']) || empty($input['field_id'])) {
                $this->jsonResponse(['success' => false, 'message' => 'ID de categoría y campo son requeridos'], 400);
                return;
            }

            // Obtener información del campo para validar el tipo
            $field = $this->categoryFieldModel->getById($input['field_id']);
            if (!$field) {
                $this->jsonResponse(['success' => false, 'message' => 'Campo no encontrado'], 404);
                return;
            }

            $success = $this->categoryFieldModel->saveFieldValue(
                $input['category_id'],
                $input['field_id'],
                $input['value'] ?? null,
                $field['field_type']
            );

            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Valor guardado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo guardar el valor'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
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
}
