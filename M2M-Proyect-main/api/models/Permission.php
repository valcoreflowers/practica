<?php
require_once 'BaseModel.php';

/**
 * Modelo Permission - Gestión de permisos del sistema
 * Maneja permisos disponibles y su asignación a roles
 */
class Permission extends BaseModel
{
    protected $table = 'permissions';

    /**
     * Obtener todos los permisos con información de uso
     * @return array Permisos con estadísticas
     */
    public function getAllWithUsage()
    {
        try {
            $query = "
                SELECT 
                    p.*,
                    COUNT(rp.role_id) as role_count
                FROM permissions p
                LEFT JOIN role_permissions rp ON p.id = rp.permission_id
                GROUP BY p.id
                ORDER BY p.name ASC
            ";
            $stmt = $this->query($query);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener permisos: " . $e->getMessage());
        }
    }

    /**
     * Obtener permisos no asignados a un rol específico
     * @param int $roleId ID del rol
     * @return array Permisos disponibles
     */
    public function getAvailableForRole($roleId)
    {
        try {
            $query = "
                SELECT p.*
                FROM permissions p
                WHERE p.id NOT IN (
                    SELECT rp.permission_id 
                    FROM role_permissions rp 
                    WHERE rp.role_id = :role_id
                )
                ORDER BY p.name ASC
            ";
            $stmt = $this->query($query, [':role_id' => $roleId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener permisos disponibles: " . $e->getMessage());
        }
    }

    /**
     * Obtener roles que tienen un permiso específico
     * @param int $permissionId ID del permiso
     * @return array Roles con el permiso
     */
    public function getRolesWithPermission($permissionId)
    {
        try {
            $query = "
                SELECT r.id, r.name, r.description
                FROM roles r
                INNER JOIN role_permissions rp ON r.id = rp.role_id
                WHERE rp.permission_id = :permission_id
                ORDER BY r.name ASC
            ";
            $stmt = $this->query($query, [':permission_id' => $permissionId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener roles: " . $e->getMessage());
        }
    }

    /**
     * Verificar si un permiso está siendo usado
     * @param int $permissionId ID del permiso
     * @return bool True si está siendo usado
     */
    public function isPermissionInUse($permissionId)
    {
        try {
            $query = "SELECT COUNT(*) as count FROM role_permissions WHERE permission_id = :permission_id";
            $stmt = $this->query($query, [':permission_id' => $permissionId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al verificar uso del permiso: " . $e->getMessage());
        }
    }
}
