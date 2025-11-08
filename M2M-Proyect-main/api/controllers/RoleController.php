<?php
include_once __DIR__ . '/../models/Role.php';

/**
 * Controlador de Roles
 * Gestiona roles y permisos del sistema
 */
class RoleController
{
    private $roleModel;

    public function __construct()
    {
        $this->roleModel = new Role();
    }

    /**
     * Obtener todos los roles
     * GET /roles
     */
    public function getRoles()
    {
        try {
            $roles = $this->roleModel->getAll();
            $this->jsonResponse(['success' => true, 'data' => $roles]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtener un rol específico
     * GET /roles/{id}
     */
    public function getRole($id)
    {
        try {
            $role = $this->roleModel->getById($id);
            if (!$role) {
                $this->jsonResponse(['success' => false, 'message' => 'Rol no encontrado'], 404);
                return;
            }
            $this->jsonResponse(['success' => true, 'data' => $role]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Crear nuevo rol
     * POST /roles
     */
    public function createRole()
    {
        try {
            $input = $this->getJsonInput();

            if (empty($input['name'])) {
                $this->jsonResponse(['success' => false, 'message' => 'El nombre es requerido'], 400);
                return;
            }

            $id = $this->roleModel->create($input);
            $this->jsonResponse([
                'success' => true,
                'message' => 'Rol creado exitosamente',
                'id' => $id
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Actualizar rol
     * PUT /roles/{id}
     */
    public function updateRole($id)
    {
        try {
            $input = $this->getJsonInput();
            $success = $this->roleModel->update($id, $input);

            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Rol actualizado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo actualizar el rol'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Eliminar rol
     * DELETE /roles/{id}
     */
    public function deleteRole($id)
    {
        try {
            $success = $this->roleModel->delete($id);

            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Rol eliminado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar el rol'], 400);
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
