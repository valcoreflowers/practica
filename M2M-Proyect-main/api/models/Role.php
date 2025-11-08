<?php
require_once 'BaseModel.php';

/**
 * Modelo Role - Gestión de roles y permisos
 * Maneja roles del sistema y sus permisos asociados
 */
class Role extends BaseModel
{
    protected $table = 'roles';

    /**
     * Obtener rol con sus permisos
     * @param int $roleId ID del rol
     * @return array|false Rol con permisos o false
     */
    public function getWithPermissions($roleId)
    {
        try {
            $role = $this->getById($roleId);
            if (!$role) {
                return false;
            }

            $role['permissions'] = $this->getRolePermissions($roleId);
            return $role;
        } catch (Exception $e) {
            throw new Exception("Error al obtener rol con permisos: " . $e->getMessage());
        }
    }

    /**
     * Obtener todos los roles con cantidad de usuarios
     * @return array Roles con estadísticas
     */
    public function getAllWithStats()
    {
        try {
            $query = "
                SELECT 
                    r.*,
                    COUNT(ur.user_id) as user_count
                FROM roles r
                LEFT JOIN user_roles ur ON r.id = ur.role_id
                GROUP BY r.id
                ORDER BY r.name ASC
            ";
            $stmt = $this->query($query);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener roles: " . $e->getMessage());
        }
    }

    /**
     * Obtener permisos de un rol
     * @param int $roleId ID del rol
     * @return array Lista de permisos
     */
    public function getRolePermissions($roleId)
    {
        try {
            $query = "
                SELECT p.id, p.name, p.description
                FROM permissions p
                INNER JOIN role_permissions rp ON p.id = rp.permission_id
                WHERE rp.role_id = :role_id
                ORDER BY p.name ASC
            ";
            $stmt = $this->query($query, [':role_id' => $roleId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener permisos del rol: " . $e->getMessage());
        }
    }

    /**
     * Asignar permiso a rol
     * @param int $roleId ID del rol
     * @param int $permissionId ID del permiso
     * @return bool True si se asignó correctamente
     */
    public function assignPermission($roleId, $permissionId)
    {
        try {
            // Verificar si ya tiene el permiso
            $query = "SELECT id FROM role_permissions WHERE role_id = :role_id AND permission_id = :permission_id";
            $stmt = $this->query($query, [':role_id' => $roleId, ':permission_id' => $permissionId]);

            if ($stmt->fetch()) {
                throw new Exception("El rol ya tiene este permiso asignado");
            }

            // Asignar permiso
            $query = "INSERT INTO role_permissions (role_id, permission_id) VALUES (:role_id, :permission_id)";
            $stmt = $this->query($query, [':role_id' => $roleId, ':permission_id' => $permissionId]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al asignar permiso: " . $e->getMessage());
        }
    }

    /**
     * Remover permiso de rol
     * @param int $roleId ID del rol
     * @param int $permissionId ID del permiso
     * @return bool True si se removió correctamente
     */
    public function removePermission($roleId, $permissionId)
    {
        try {
            $query = "DELETE FROM role_permissions WHERE role_id = :role_id AND permission_id = :permission_id";
            $stmt = $this->query($query, [':role_id' => $roleId, ':permission_id' => $permissionId]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al remover permiso: " . $e->getMessage());
        }
    }

    /**
     * Sincronizar permisos de un rol (reemplazar todos)
     * @param int $roleId ID del rol
     * @param array $permissionIds Lista de IDs de permisos
     * @return bool True si se sincronizó correctamente
     */
    public function syncPermissions($roleId, $permissionIds)
    {
        try {
            // Iniciar transacción
            $this->conn->beginTransaction();

            // Remover todos los permisos actuales
            $query = "DELETE FROM role_permissions WHERE role_id = :role_id";
            $stmt = $this->query($query, [':role_id' => $roleId]);

            // Agregar nuevos permisos
            if (!empty($permissionIds)) {
                $query = "INSERT INTO role_permissions (role_id, permission_id) VALUES (:role_id, :permission_id)";
                $stmt = $this->conn->prepare($query);

                foreach ($permissionIds as $permissionId) {
                    $stmt->execute([':role_id' => $roleId, ':permission_id' => $permissionId]);
                }
            }

            // Confirmar transacción
            $this->conn->commit();
            return true;
        } catch (PDOException $e) {
            // Revertir transacción
            $this->conn->rollBack();
            throw new Exception("Error al sincronizar permisos: " . $e->getMessage());
        }
    }

    /**
     * Obtener usuarios asignados a un rol
     * @param int $roleId ID del rol
     * @return array Usuarios con el rol
     */
    public function getRoleUsers($roleId)
    {
        try {
            $query = "
                SELECT u.id, u.name, u.email, ur.assigned_at
                FROM users u
                INNER JOIN user_roles ur ON u.id = ur.user_id
                WHERE ur.role_id = :role_id
                ORDER BY u.name ASC
            ";
            $stmt = $this->query($query, [':role_id' => $roleId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener usuarios del rol: " . $e->getMessage());
        }
    }

    /**
     * Verificar si un rol tiene un permiso específico
     * @param int $roleId ID del rol
     * @param string $permissionName Nombre del permiso
     * @return bool True si tiene el permiso
     */
    public function hasPermission($roleId, $permissionName)
    {
        try {
            $query = "
                SELECT COUNT(*) as count
                FROM permissions p
                INNER JOIN role_permissions rp ON p.id = rp.permission_id
                WHERE rp.role_id = :role_id AND p.name = :permission_name
            ";
            $stmt = $this->query($query, [
                ':role_id' => $roleId,
                ':permission_name' => $permissionName
            ]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al verificar permiso: " . $e->getMessage());
        }
    }
}
