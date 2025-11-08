<?php
require_once 'BaseModel.php';

/**
 * Modelo Category - Gestión de categorías del proyecto
 * Maneja estructura jerárquica, estados, progreso y asignaciones
 */
class Category extends BaseModel
{
    protected $table = 'categories';

    /**
     * Obtener categoría por ID (método base heredado mejorado)
     * @param int $id ID de la categoría
     * @return array|null Datos de la categoría o null si no existe
     */
    public function getById($id)
    {
        $sql = "SELECT * FROM categories WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Obtener categoría con conteos de hijos y campos
     * @param int $id ID de la categoría
     * @return array|null Datos de la categoría con conteos o null si no existe
     */
    public function getCategoryWithCounts($id)
    {
        try {
            // Sin GROUP BY → evita errores con ONLY_FULL_GROUP_BY
            $sql = "
                SELECT 
                    c.*,
                    (SELECT COUNT(*) FROM categories sub WHERE sub.parent_id = c.id) AS children_count,
                    (SELECT COUNT(*) FROM category_fields cf WHERE cf.category_id = c.id) AS fields_count
                FROM categories c
                WHERE c.id = ?
                LIMIT 1
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Exception $e) {
            error_log('[CategoryModel] getCategoryWithCounts error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtener categorías por proyecto con estructura jerárquica
     * @param int $projectId ID del proyecto
     * @return array Categorías organizadas jerárquicamente
     */
    public function getByProject($projectId)
    {
        try {
            $query = "
                SELECT * FROM categories 
                WHERE project_id = :project_id 
                ORDER BY parent_id ASC, name ASC
            ";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener categorías: " . $e->getMessage());
        }
    }

    /**
     * Obtener categorías principales (sin padre) de un proyecto
     * @param int $projectId ID del proyecto
     * @return array Categorías principales
     */
    public function getMainCategories($projectId)
    {
        try {
            $query = "
                SELECT * FROM categories 
                WHERE project_id = :project_id AND parent_id IS NULL
                ORDER BY name ASC
            ";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener categorías principales: " . $e->getMessage());
        }
    }

    /**
     * Obtener subcategorías de una categoría padre
     * @param int $parentId ID de la categoría padre
     * @return array Subcategorías
     */
    public function getSubcategories($parentId)
    {
        try {
            $query = "
                SELECT * FROM categories 
                WHERE parent_id = :parent_id
                ORDER BY name ASC
            ";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':parent_id', $parentId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener subcategorías: " . $e->getMessage());
        }
    }

    /**
     * Obtener categorías con filtros múltiples
     * @param int|null $parentId ID del padre (null para principales)
     * @param int|null $projectId ID del proyecto
     * @return array Categorías filtradas
     */
    public function getByFilters($parentId = null, $projectId = null)
    {
        try {
            $conditions = [];
            $params = [];

            if ($parentId !== null) {
                $conditions[] = "parent_id = :parent_id";
                $params[':parent_id'] = $parentId;
            }

            if ($projectId !== null) {
                $conditions[] = "project_id = :project_id";
                $params[':project_id'] = $projectId;
            }

            $whereClause = empty($conditions) ? "" : "WHERE " . implode(" AND ", $conditions);

            $query = "SELECT * FROM categories $whereClause ORDER BY name ASC";
            $stmt = $this->conn->prepare($query);

            foreach ($params as $param => $value) {
                $stmt->bindValue($param, $value, PDO::PARAM_INT);
            }

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener categorías filtradas: " . $e->getMessage());
        }
    }

    /**
     * Obtener usuarios asignados a una categoría
     * @param int $categoryId ID de la categoría
     * @return array Usuarios asignados
     */
    public function getUsers($categoryId)
    {
        try {
            $query = "
                SELECT u.id, u.name, u.email
                FROM users u
                INNER JOIN category_users cu ON u.id = cu.user_id
                WHERE cu.category_id = :category_id
                ORDER BY u.name ASC
            ";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener usuarios: " . $e->getMessage());
        }
    }

    /**
     * Asignar usuario a categoría
     * @param int $categoryId ID de la categoría
     * @param int $userId ID del usuario
     * @return bool True si se asignó correctamente
     */
    public function assignUser($categoryId, $userId)
    {
        try {
            // Verificar si ya está asignado
            $query = "SELECT id FROM category_users WHERE category_id = :category_id AND user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->fetch()) {
                throw new Exception("El usuario ya está asignado a esta categoría");
            }

            // Asignar usuario
            $query = "INSERT INTO category_users (category_id, user_id) VALUES (:category_id, :user_id)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            throw new Exception("Error al asignar usuario: " . $e->getMessage());
        }
    }

    /**
     * Remover usuario de categoría
     * @param int $categoryId ID de la categoría
     * @param int $userId ID del usuario
     * @return bool True si se removió correctamente
     */
    public function removeUser($categoryId, $userId)
    {
        try {
            $query = "DELETE FROM category_users WHERE category_id = :category_id AND user_id = :user_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
            $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            throw new Exception("Error al remover usuario: " . $e->getMessage());
        }
    }

    /**
     * Obtener estadísticas de categorías por proyecto
     * @param int $projectId ID del proyecto
     * @return array Estadísticas
     */
    public function getCategoryStatsByProject($projectId)
    {
        try {
            $query = "
                SELECT 
                    status,
                    COUNT(*) as count,
                    AVG(progress_percentage) as avg_progress
                FROM categories 
                WHERE project_id = :project_id
                GROUP BY status
            ";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':project_id', $projectId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener estadísticas: " . $e->getMessage());
        }
    }


    /**
     * obtener categorías con conteo de subcategorías
     */
    public function getCategoriesWithChildrenCount($projectId, $parentId = null)
    {
        try {
            $sql = "
            SELECT 
                c.*,
                COUNT(sub.id) as children_count
            FROM categories c
            LEFT JOIN categories sub ON sub.parent_id = c.id AND sub.project_id = c.project_id
            WHERE c.project_id = ? 
            AND c.parent_id " . ($parentId ? "= ?" : "IS NULL") . "
            GROUP BY c.id
            ORDER BY c.created_at ASC
        ";

            $params = [$projectId];
            if ($parentId) {
                $params[] = $parentId;
            }

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error getting categories with children count: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener categoría individual con conteo de subcategorías
     */
    public function getCategoryWithChildrenCount($id)
    {
        try {
            $sql = "
            SELECT 
                c.*,
                COUNT(sub.id) as children_count,
                (SELECT COUNT(*) FROM category_fields cf WHERE cf.category_id = c.id) as fields_count
            FROM categories c
            LEFT JOIN categories sub ON sub.parent_id = c.id AND sub.project_id = c.project_id
            WHERE c.id = ?
            GROUP BY c.id
        ";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$id]);

            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error getting category with children count: " . $e->getMessage());
            return null;
        }
    }


    /**
     * Registrar cambio en el historial (logs)
     * @param int $categoryId ID de la categoría
     * @param string $action Acción realizada
     * @param string $details Detalles del cambio
     * @param int $userId ID del usuario que hizo el cambio
     * @return bool True si se registró correctamente
     */
    public function logChange($categoryId, $action, $details, $userId)
    {
        try {
            $query = "
                INSERT INTO logs (category_id, action, details, changed_by, changed_at) 
                VALUES (:category_id, :action, :details, :changed_by, NOW())
            ";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
            $stmt->bindParam(':action', $action);
            $stmt->bindParam(':details', $details);
            $stmt->bindParam(':changed_by', $userId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            throw new Exception("Error al registrar cambio: " . $e->getMessage());
        }
    }

    /**
     * Obtener historial de cambios de una categoría
     * @param int $categoryId ID de la categoría
     * @return array Historial de cambios
     */
    public function getStatusHistory($categoryId)
    {
        try {
            $query = "
                SELECT l.*, u.name as changed_by_name
                FROM logs l
                LEFT JOIN users u ON l.changed_by = u.id
                WHERE l.category_id = :category_id
                ORDER BY l.changed_at DESC
            ";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener historial: " . $e->getMessage());
        }
    }

    /**
     * Actualizar estado y registrar en historial
     * @param int $id ID de la categoría
     * @param array $data Datos a actualizar
     * @param int $userId ID del usuario que hace el cambio
     * @return bool True si se actualizó correctamente
     */
    public function updateWithHistory($id, $data, $userId)
    {
        try {
            // Obtener estado anterior
            $current = $this->getById($id);
            $previousStatus = $current['status'] ?? null;

            // Actualizar categoría
            $result = $this->update($id, $data);

            if ($result && isset($data['status']) && $data['status'] !== $previousStatus) {
                // Registrar cambio en historial
                $details = "Estado cambiado de '{$previousStatus}' a '{$data['status']}'";
                $this->logChange($id, 'status_change', $details, $userId);
            }

            return $result;
        } catch (Exception $e) {
            throw new Exception("Error al actualizar con historial: " . $e->getMessage());
        }
    }

    /**
     * Obtener notas de una categoría
     * @param int $categoryId ID de la categoría
     * @return array Notas de la categoría
     */
    public function getNotes($categoryId)
    {
        try {
            $query = "
                SELECT 
                    cn.*,
                    u.name as user_name
                FROM category_notes cn
                LEFT JOIN users u ON cn.user_id = u.id
                WHERE cn.category_id = :category_id
                ORDER BY cn.created_at DESC
            ";
            $stmt = $this->query($query, [':category_id' => $categoryId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener notas: " . $e->getMessage());
        }
    }

    /**
     * Agregar nota a categoría
     * @param int $categoryId ID de la categoría
     * @param int $userId ID del usuario
     * @param string $note Contenido de la nota
     * @param string $noteType Tipo de nota
     * @return int ID de la nota creada
     */
    public function addNote($categoryId, $userId, $note, $noteType = 'comment')
    {
        try {
            $query = "
                INSERT INTO category_notes (category_id, user_id, note, note_type, created_at)
                VALUES (:category_id, :user_id, :note, :note_type, NOW())
            ";
            $stmt = $this->query($query, [
                ':category_id' => $categoryId,
                ':user_id' => $userId,
                ':note' => $note,
                ':note_type' => $noteType
            ]);
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error al agregar nota: " . $e->getMessage());
        }
    }

    /**
     * Obtener entregables de una categoría
     * @param int $categoryId ID de la categoría
     * @return array Entregables de la categoría
     */
    public function getDeliverables($categoryId)
    {
        try {
            $query = "
                SELECT 
                    cd.*,
                    u.name as uploaded_by_name
                FROM category_deliverables cd
                LEFT JOIN users u ON cd.uploaded_by = u.id
                WHERE cd.category_id = :category_id
                ORDER BY cd.uploaded_at DESC
            ";
            $stmt = $this->query($query, [':category_id' => $categoryId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener entregables: " . $e->getMessage());
        }
    }

    /**
     * Agregar entregable a categoría
     * @param array $data Datos del entregable
     * @return int ID del entregable creado
     */
    public function addDeliverable($data)
    {
        try {
            $query = "
                INSERT INTO category_deliverables 
                (category_id, name, description, file_path, file_type, file_size, uploaded_by, is_final_deliverable, uploaded_at)
                VALUES (:category_id, :name, :description, :file_path, :file_type, :file_size, :uploaded_by, :is_final_deliverable, NOW())
            ";
            $stmt = $this->query($query, $data);
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error al agregar entregable: " . $e->getMessage());
        }
    }

    /**
     * Obtener historial de estados específico para categorías
     * @param int $categoryId ID de la categoría
     * @return array Historial detallado
     */
    public function getDetailedStatusHistory($categoryId)
    {
        try {
            $query = "
                SELECT 
                    csh.*,
                    u.name as changed_by_name
                FROM category_status_history csh
                LEFT JOIN users u ON csh.changed_by = u.id
                WHERE csh.category_id = :category_id
                ORDER BY csh.changed_at DESC
            ";
            $stmt = $this->query($query, [':category_id' => $categoryId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener historial detallado: " . $e->getMessage());
        }
    }

    /**
     * Registrar cambio de estado en tabla específica
     * @param int $categoryId ID de la categoría
     * @param string $previousStatus Estado anterior
     * @param string $newStatus Nuevo estado
     * @param int $changedBy ID del usuario
     * @param string $reason Razón del cambio
     * @return bool True si se registró correctamente
     */
    public function saveStatusHistory($categoryId, $previousStatus, $newStatus, $changedBy, $reason = null)
    {
        try {
            $query = "
                INSERT INTO category_status_history 
                (category_id, previous_status, new_status, changed_by, change_reason, changed_at)
                VALUES (:category_id, :previous_status, :new_status, :changed_by, :change_reason, NOW())
            ";
            $stmt = $this->query($query, [
                ':category_id' => $categoryId,
                ':previous_status' => $previousStatus,
                ':new_status' => $newStatus,
                ':changed_by' => $changedBy,
                ':change_reason' => $reason
            ]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al guardar historial: " . $e->getMessage());
        }
    }

    /**
     * Crear categoría
     * @param array $data Datos de la categoría
     * @return int ID de la categoría creada
     */

    public function create($data)
    {
        $db = $this->conn;
        $stmt = $db->prepare("INSERT INTO categories (project_id, parent_id, name, description, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $data['project_id'],
            $data['parent_id'],
            $data['name'],
            $data['description'],
            $data['status']
        ]);
        return $db->lastInsertId();
    }
}
