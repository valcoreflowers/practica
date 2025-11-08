<?php
require_once 'BaseModel.php';

/**
 * Modelo Project - Gestión completa de proyectos
 * Maneja información del proyecto, estados, progreso y estadísticas
 */
class Project extends BaseModel
{
    protected $table = 'projects';

    /**
     * Obtener todos los proyectos con estadísticas
     * @return array Proyectos con información adicional
     */
    public function getAllWithStats()
    {
        try {
            $query = "
                SELECT 
                    p.*,
                    COUNT(c.id) as total_categories,
                    AVG(c.progress_percentage) as avg_progress,
                    SUM(CASE WHEN c.status = 'completed' THEN 1 ELSE 0 END) as completed_categories,
                    SUM(CASE WHEN c.status = 'delivered' THEN 1 ELSE 0 END) as delivered_categories
                FROM projects p
                LEFT JOIN categories c ON p.id = c.project_id
                GROUP BY p.id
                ORDER BY p.created_at DESC
            ";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener proyectos: " . $e->getMessage());
        }
    }

    /**
     * Obtener proyecto con todas sus categorías
     * @param int $projectId ID del proyecto
     * @return array Información completa del proyecto
     */
    public function getWithCategories($projectId)
    {
        try {
            $project = $this->getById($projectId);
            if (!$project) {
                return [];
            }

            // Obtener categorías del proyecto
            $categoryModel = new Category();
            $project['categories'] = $categoryModel->getByProject($projectId);

            return $project;
        } catch (Exception $e) {
            throw new Exception("Error al obtener proyecto con categorías: " . $e->getMessage());
        }
    }

    /**
     * Obtener estadísticas detalladas del proyecto
     * @param int $projectId ID del proyecto
     * @return array Estadísticas completas
     */
    public function getDetailedStats($projectId)
    {
        try {
            $query = "
                SELECT 
                    COUNT(*) as total_categories,
                    SUM(CASE WHEN status = 'not_started' THEN 1 ELSE 0 END) as not_started,
                    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                    AVG(progress_percentage) as avg_progress,
                    SUM(estimated_hours) as total_estimated_hours,
                    SUM(actual_hours) as total_actual_hours,
                    COUNT(DISTINCT cu.user_id) as assigned_users
                FROM categories c
                LEFT JOIN category_users cu ON c.id = cu.category_id
                WHERE c.project_id = :project_id
            ";
            $stmt = $this->query($query, [':project_id' => $projectId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener estadísticas: " . $e->getMessage());
        }
    }

    /**
     * Actualizar progreso automático basado en categorías
     * @param int $projectId ID del proyecto
     * @return bool True si se actualizó correctamente
     */
    public function updateProgressFromCategories($projectId)
    {
        try {
            $query = "
                UPDATE projects 
                SET progress_percentage = (
                    SELECT AVG(progress_percentage) 
                    FROM categories 
                    WHERE project_id = :project_id
                )
                WHERE id = :project_id
            ";
            $stmt = $this->query($query, [':project_id' => $projectId]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al actualizar progreso: " . $e->getMessage());
        }
    }

    /**
     * Obtener historial de estados del proyecto
     * @param int $projectId ID del proyecto
     * @return array Historial de cambios
     */
    public function getStatusHistory($projectId)
    {
        try {
            $query = "
                SELECT 
                    psh.*,
                    u.name as changed_by_name
                FROM project_status_history psh
                LEFT JOIN users u ON psh.changed_by = u.id
                WHERE psh.project_id = :project_id
                ORDER BY psh.changed_at DESC
            ";
            $stmt = $this->query($query, [':project_id' => $projectId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener historial: " . $e->getMessage());
        }
    }

    /**
     * Registrar cambio de estado en el historial
     * @param int $projectId ID del proyecto
     * @param string $previousStatus Estado anterior
     * @param string $newStatus Nuevo estado
     * @param int $changedBy ID del usuario que hizo el cambio
     * @param string $reason Razón del cambio
     * @return bool True si se registró correctamente
     */
    public function saveStatusHistory($projectId, $previousStatus, $newStatus, $changedBy, $reason = null)
    {
        try {
            $query = "
                INSERT INTO project_status_history 
                (project_id, previous_status, new_status, changed_by, change_reason, changed_at)
                VALUES (:project_id, :previous_status, :new_status, :changed_by, :change_reason, NOW())
            ";
            $stmt = $this->query($query, [
                ':project_id' => $projectId,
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
     * Actualizar estado del proyecto y registrar en historial
     * @param int $projectId ID del proyecto
     * @param array $data Datos a actualizar
     * @param int $userId ID del usuario que hace el cambio
     * @return bool True si se actualizó correctamente
     */
    public function updateWithHistory($projectId, $data, $userId)
    {
        try {
            // Obtener estado anterior
            $current = $this->getById($projectId);
            $previousStatus = $current['status'] ?? null;

            // Actualizar fechas automáticamente según el estado
            if (isset($data['status'])) {
                switch ($data['status']) {
                    case 'completed':
                        $data['completed_date'] = date('Y-m-d H:i:s');
                        break;
                    case 'delivered':
                        $data['delivered_date'] = date('Y-m-d H:i:s');
                        if (!$current['completed_date']) {
                            $data['completed_date'] = date('Y-m-d H:i:s');
                        }
                        break;
                }
            }

            // Actualizar proyecto
            $result = $this->update($projectId, $data);

            // Registrar cambio de estado si hubo cambio
            if ($result && isset($data['status']) && $data['status'] !== $previousStatus) {
                $this->saveStatusHistory(
                    $projectId,
                    $previousStatus,
                    $data['status'],
                    $userId,
                    $data['change_reason'] ?? null
                );
            }

            return $result;
        } catch (Exception $e) {
            throw new Exception("Error al actualizar proyecto: " . $e->getMessage());
        }
    }

    /**
     * Obtener notas del proyecto
     * @param int $projectId ID del proyecto
     * @return array Notas del proyecto
     */
    public function getNotes($projectId)
    {
        try {
            $query = "
                SELECT 
                    pn.*,
                    u.name as user_name
                FROM project_notes pn
                LEFT JOIN users u ON pn.user_id = u.id
                WHERE pn.project_id = :project_id
                ORDER BY pn.created_at DESC
            ";
            $stmt = $this->query($query, [':project_id' => $projectId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener notas: " . $e->getMessage());
        }
    }

    /**
     * Agregar nota al proyecto
     * @param int $projectId ID del proyecto
     * @param int $userId ID del usuario
     * @param string $note Contenido de la nota
     * @param string $noteType Tipo de nota
     * @return int ID de la nota creada
     */
    public function addNote($projectId, $userId, $note, $noteType = 'comment')
    {
        try {
            $query = "
                INSERT INTO project_notes (project_id, user_id, note, note_type, created_at)
                VALUES (:project_id, :user_id, :note, :note_type, NOW())
            ";
            $stmt = $this->query($query, [
                ':project_id' => $projectId,
                ':user_id' => $userId,
                ':note' => $note,
                ':note_type' => $noteType
            ]);
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error al agregar nota: " . $e->getMessage());
        }
    }
}
