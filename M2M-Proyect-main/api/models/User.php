<?php
require_once 'BaseModel.php';

/**
 * Modelo User - Gestión completa de usuarios
 * Maneja autenticación, roles, permisos y asignaciones
 */
class User extends BaseModel
{
    protected $table = 'users';

    /**
     * Crear usuario con validaciones
     * @param array $data Datos del usuario
     * @return int ID del usuario creado
     */
    public function create($data)
    {
        // Validar email único
        if ($this->emailExists($data['email'])) {
            throw new Exception("El email ya está registrado");
        }

        // Hashear contraseña si se proporciona
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        return parent::create($data);
    }

    /**
     * Verificar si un email ya existe
     * @param string $email Email a verificar
     * @return bool True si existe
     */
    private function emailExists($email)
    {
        try {
            $query = "SELECT id FROM users WHERE email = :email LIMIT 1";
            $stmt = $this->query($query, [':email' => $email]);
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            throw new Exception("Error al verificar email: " . $e->getMessage());
        }
    }

    /**
     * Obtener usuario por email
     * @param string $email Email del usuario
     * @return array|false Datos del usuario o false
     */
    public function getByEmail($email)
    {
        try {
            $query = "SELECT * FROM users WHERE email = :email LIMIT 1";
            $stmt = $this->query($query, [':email' => $email]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener usuario: " . $e->getMessage());
        }
    }

    /**
     * Verificar credenciales de login
     * @param string $email Email del usuario
     * @param string $password Contraseña
     * @return array|false Datos del usuario o false
     */
    public function authenticate($email, $password)
    {
        $user = $this->getByEmail($email);

        if ($user && isset($user['password']) && password_verify($password, $user['password'])) {
            // No devolver la contraseña
            unset($user['password']);
            return $user;
        }

        return false;
    }

    /**
     * Obtener roles de un usuario
     * @param int $userId ID del usuario
     * @return array Lista de roles
     */
    public function getUserRoles($userId)
    {
        try {
            $query = "
                SELECT r.id, r.name, r.description, ur.assigned_at
                FROM roles r
                INNER JOIN user_roles ur ON r.id = ur.role_id
                WHERE ur.user_id = :user_id
                ORDER BY r.name ASC
            ";
            $stmt = $this->query($query, [':user_id' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener roles: " . $e->getMessage());
        }
    }

    /**
     * Obtener permisos de un usuario (a través de sus roles)
     * @param int $userId ID del usuario
     * @return array Lista de permisos
     */
    public function getUserPermissions($userId)
    {
        try {
            $query = "
                SELECT DISTINCT p.id, p.name, p.description
                FROM permissions p
                INNER JOIN role_permissions rp ON p.id = rp.permission_id
                INNER JOIN user_roles ur ON rp.role_id = ur.role_id
                WHERE ur.user_id = :user_id
                ORDER BY p.name ASC
            ";
            $stmt = $this->query($query, [':user_id' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener permisos: " . $e->getMessage());
        }
    }

    /**
     * Verificar si un usuario tiene un permiso específico
     * @param int $userId ID del usuario
     * @param string $permissionName Nombre del permiso
     * @return bool True si tiene el permiso
     */
    public function hasPermission($userId, $permissionName)
    {
        try {
            $query = "
                SELECT COUNT(*) as count
                FROM permissions p
                INNER JOIN role_permissions rp ON p.id = rp.permission_id
                INNER JOIN user_roles ur ON rp.role_id = ur.role_id
                WHERE ur.user_id = :user_id AND p.name = :permission_name
            ";
            $stmt = $this->query($query, [
                ':user_id' => $userId,
                ':permission_name' => $permissionName
            ]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al verificar permiso: " . $e->getMessage());
        }
    }

    /**
     * Asignar rol a usuario
     * @param int $userId ID del usuario
     * @param int $roleId ID del rol
     * @return bool True si se asignó correctamente
     */
    public function assignRole($userId, $roleId)
    {
        try {
            // Verificar si ya tiene el rol
            $query = "SELECT id FROM user_roles WHERE user_id = :user_id AND role_id = :role_id";
            $stmt = $this->query($query, [':user_id' => $userId, ':role_id' => $roleId]);

            if ($stmt->fetch()) {
                throw new Exception("El usuario ya tiene este rol asignado");
            }

            // Asignar rol
            $query = "INSERT INTO user_roles (user_id, role_id, assigned_at) VALUES (:user_id, :role_id, NOW())";
            $stmt = $this->query($query, [':user_id' => $userId, ':role_id' => $roleId]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al asignar rol: " . $e->getMessage());
        }
    }

    /**
     * Remover rol de usuario
     * @param int $userId ID del usuario
     * @param int $roleId ID del rol
     * @return bool True si se removió correctamente
     */
    public function removeRole($userId, $roleId)
    {
        try {
            $query = "DELETE FROM user_roles WHERE user_id = :user_id AND role_id = :role_id";
            $stmt = $this->query($query, [':user_id' => $userId, ':role_id' => $roleId]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al remover rol: " . $e->getMessage());
        }
    }

    /**
     * Obtener usuarios disponibles para asignar
     * @return array Lista de usuarios
     */
    public function getAvailableUsers()
    {
        try {
            $query = "SELECT id, name, email FROM users ORDER BY name ASC";
            $stmt = $this->query($query);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener usuarios: " . $e->getMessage());
        }
    }

    /**
     * Obtener categorías asignadas a un usuario
     * @param int $userId ID del usuario
     * @return array Categorías asignadas
     */
    public function getAssignedCategories($userId)
    {
        try {
            $query = "
                SELECT 
                    c.*,
                    p.name as project_name
                FROM categories c
                INNER JOIN category_users cu ON c.id = cu.category_id
                LEFT JOIN projects p ON c.project_id = p.id
                WHERE cu.user_id = :user_id
                ORDER BY c.name ASC
            ";
            $stmt = $this->query($query, [':user_id' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener categorías asignadas: " . $e->getMessage());
        }
    }

    /**
     * Obtener estadísticas de trabajo de un usuario
     * @param int $userId ID del usuario
     * @return array Estadísticas del usuario
     */
    public function getUserStats($userId)
    {
        try {
            $query = "
                SELECT 
                    COUNT(*) as total_categories,
                    SUM(CASE WHEN c.status = 'not_started' THEN 1 ELSE 0 END) as not_started,
                    SUM(CASE WHEN c.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN c.status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN c.status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                    AVG(c.progress_percentage) as avg_progress,
                    SUM(c.estimated_hours) as total_estimated_hours,
                    SUM(c.actual_hours) as total_actual_hours
                FROM categories c
                INNER JOIN category_users cu ON c.id = cu.category_id
                WHERE cu.user_id = :user_id
            ";
            $stmt = $this->query($query, [':user_id' => $userId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener estadísticas: " . $e->getMessage());
        }
    }
}
