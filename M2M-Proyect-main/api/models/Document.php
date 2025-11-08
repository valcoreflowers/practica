<?php
require_once 'BaseModel.php';

/**
 * Modelo Document - Gestión de documentos y versiones
 * Maneja documentos de categorías con control de versiones
 */
class Document extends BaseModel
{
    protected $table = 'documents';

    /**
     * Obtener documentos de una categoría con sus versiones
     * @param int $categoryId ID de la categoría
     * @return array Documentos con versiones
     */
    public function getByCategoryWithVersions($categoryId)
    {
        try {
            $query = "
                SELECT 
                    d.*,
                    COUNT(dv.id) as version_count,
                    MAX(dv.version_number) as latest_version
                FROM documents d
                LEFT JOIN document_versions dv ON d.id = dv.document_id
                WHERE d.category_id = :category_id
                GROUP BY d.id
                ORDER BY d.created_at DESC
            ";
            $stmt = $this->query($query, [':category_id' => $categoryId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener documentos: " . $e->getMessage());
        }
    }

    /**
     * Obtener versiones de un documento
     * @param int $documentId ID del documento
     * @return array Versiones del documento
     */
    public function getVersions($documentId)
    {
        try {
            $query = "
                SELECT 
                    dv.*,
                    u.name as uploaded_by_name
                FROM document_versions dv
                LEFT JOIN users u ON dv.uploaded_by = u.id
                WHERE dv.document_id = :document_id
                ORDER BY dv.version_number DESC
            ";
            $stmt = $this->query($query, [':document_id' => $documentId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener versiones: " . $e->getMessage());
        }
    }

    /**
     * Agregar nueva versión a un documento
     * @param int $documentId ID del documento
     * @param string $filePath Ruta del archivo
     * @param int $uploadedBy ID del usuario que subió
     * @return int ID de la versión creada
     */
    public function addVersion($documentId, $filePath, $uploadedBy)
    {
        try {
            // Obtener siguiente número de versión
            $query = "
                SELECT COALESCE(MAX(version_number), 0) + 1 as next_version
                FROM document_versions 
                WHERE document_id = :document_id
            ";
            $stmt = $this->query($query, [':document_id' => $documentId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $nextVersion = $result['next_version'];

            // Insertar nueva versión
            $query = "
                INSERT INTO document_versions (document_id, file_path, version_number, uploaded_by, uploaded_at)
                VALUES (:document_id, :file_path, :version_number, :uploaded_by, NOW())
            ";
            $stmt = $this->query($query, [
                ':document_id' => $documentId,
                ':file_path' => $filePath,
                ':version_number' => $nextVersion,
                ':uploaded_by' => $uploadedBy
            ]);

            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error al agregar versión: " . $e->getMessage());
        }
    }

    /**
     * Obtener última versión de un documento
     * @param int $documentId ID del documento
     * @return array|false Última versión o false
     */
    public function getLatestVersion($documentId)
    {
        try {
            $query = "
                SELECT 
                    dv.*,
                    u.name as uploaded_by_name
                FROM document_versions dv
                LEFT JOIN users u ON dv.uploaded_by = u.id
                WHERE dv.document_id = :document_id
                ORDER BY dv.version_number DESC
                LIMIT 1
            ";
            $stmt = $this->query($query, [':document_id' => $documentId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener última versión: " . $e->getMessage());
        }
    }

    /**
     * Crear documento con primera versión
     * @param array $documentData Datos del documento
     * @param string $filePath Ruta del archivo inicial
     * @param int $uploadedBy ID del usuario
     * @return int ID del documento creado
     */
    public function createWithVersion($documentData, $filePath, $uploadedBy)
    {
        try {
            // Crear documento
            $documentId = $this->create($documentData);

            // Agregar primera versión
            $this->addVersion($documentId, $filePath, $uploadedBy);

            return $documentId;
        } catch (Exception $e) {
            throw new Exception("Error al crear documento con versión: " . $e->getMessage());
        }
    }
}
