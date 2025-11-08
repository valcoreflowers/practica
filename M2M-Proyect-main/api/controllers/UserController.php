<?php
include_once __DIR__ . '/../models/User.php';

/**
 * Controlador de Usuarios
 * Gestiona usuarios, roles y permisos
 */
class UserController
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Obtener todos los usuarios
     * GET /users
     */
    public function getUsers()
    {
        try {
            $users = $this->userModel->getAll();
            $this->jsonResponse(['success' => true, 'data' => $users]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtener un usuario específico
     * GET /users/{id}
     */
    public function getUser($id)
    {
        try {
            $user = $this->userModel->getById($id);
            if (!$user) {
                $this->jsonResponse(['success' => false, 'message' => 'Usuario no encontrado'], 404);
                return;
            }
            $this->jsonResponse(['success' => true, 'data' => $user]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Crear nuevo usuario
     * POST /users
     */
    public function createUser()
    {
        try {
            $input = $this->getJsonInput();
            
            if (empty($input['name']) || empty($input['email'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Nombre y email son requeridos'], 400);
                return;
            }

            // Verificar email único
            $existingUser = $this->userModel->getByEmail($input['email']);
            if ($existingUser) {
                $this->jsonResponse(['success' => false, 'message' => 'El email ya está registrado'], 400);
                return;
            }

            $id = $this->userModel->create($input);
            $this->jsonResponse([
                'success' => true, 
                'message' => 'Usuario creado exitosamente',
                'id' => $id
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Actualizar usuario
     * PUT /users/{id}
     */
    public function updateUser($id)
    {
        try {
            $input = $this->getJsonInput();
            $success = $this->userModel->update($id, $input);
            
            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Usuario actualizado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo actualizar el usuario'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Eliminar usuario
     * DELETE /users/{id}
     */
    public function deleteUser($id)
    {
        try {
            $success = $this->userModel->delete($id);
            
            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Usuario eliminado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar el usuario'], 400);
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