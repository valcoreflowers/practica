<?php
require_once 'BaseModel.php';

/**
 * Modelo CategoryField - Gestión de campos personalizados
 * Maneja tipos de campos y sus valores para categorías
 */
class CategoryField extends BaseModel
{
    protected $table = 'category_fields';

    /**
     * Obtener todos los campos con información de uso
     * @return array Campos con estadísticas
     */
    public function getAllWithUsage()
    {
        try {
            $query = "
                SELECT 
                    cf.*,
                    COUNT(cfv.id) as usage_count
                FROM category_fields cf
                LEFT JOIN category_field_values cfv ON cf.id = cfv.field_id
                GROUP BY cf.id
                ORDER BY cf.name ASC
            ";
            $stmt = $this->query($query);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener campos: " . $e->getMessage());
        }
    }

    /**
     * Obtener campos con sus valores para una categoría
     * @param int $categoryId ID de la categoría
     * @return array Campos con valores
     */
    public function getFieldsWithValues($categoryId)
    {
        try {
            $query = "
                SELECT 
                    cf.id,
                    cf.name,
                    cf.field_type,
                    cf.created_at,
                    cfv.id as value_id,
                    cfv.value_text,
                    cfv.value_number,
                    cfv.value_date,
                    cfv.value_file
                FROM category_fields cf
                LEFT JOIN category_field_values cfv ON cf.id = cfv.field_id 
                    AND cfv.category_id = :category_id
                ORDER BY cf.name ASC
            ";
            $stmt = $this->query($query, [':category_id' => $categoryId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener campos: " . $e->getMessage());
        }
    }

    /**
     * Obtener valor específico de un campo para una categoría
     * @param int $categoryId ID de la categoría
     * @param int $fieldId ID del campo
     * @return array|false Valor del campo o false
     */
    public function getFieldValue($categoryId, $fieldId)
    {
        try {
            $query = "
                SELECT cfv.*, cf.field_type
                FROM category_field_values cfv
                INNER JOIN category_fields cf ON cfv.field_id = cf.id
                WHERE cfv.category_id = :category_id AND cfv.field_id = :field_id
            ";
            $stmt = $this->query($query, [
                ':category_id' => $categoryId,
                ':field_id' => $fieldId
            ]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener valor: " . $e->getMessage());
        }
    }

    /**
     * Guardar valor de campo para una categoría
     * @param int $categoryId ID de la categoría
     * @param int $fieldId ID del campo
     * @param mixed $value Valor a guardar
     * @param string $fieldType Tipo de campo
     * @return bool True si se guardó correctamente
     */
    public function saveFieldValue($categoryId, $fieldId, $value, $fieldType)
    {
        try {
            // Verificar si ya existe un valor
            $existing = $this->getFieldValue($categoryId, $fieldId);

            // Preparar datos según el tipo de campo
            $data = [
                'category_id' => $categoryId,
                'field_id' => $fieldId,
                'value_text' => null,
                'value_number' => null,
                'value_date' => null,
                'value_file' => null
            ];

            // Asignar valor según el tipo
            switch ($fieldType) {
                case 'text':
                    $data['value_text'] = $value;
                    break;
                case 'number':
                    $data['value_number'] = is_numeric($value) ? floatval($value) : null;
                    break;
                case 'date':
                    $data['value_date'] = $value;
                    break;
                case 'file':
                    $data['value_file'] = $value;
                    break;
            }

            if ($existing) {
                // Actualizar valor existente
                $query = "
                    UPDATE category_field_values 
                    SET value_text = :value_text, value_number = :value_number, 
                        value_date = :value_date, value_file = :value_file
                    WHERE category_id = :category_id AND field_id = :field_id
                ";
            } else {
                // Crear nuevo valor
                $query = "
                    INSERT INTO category_field_values 
                    (category_id, field_id, value_text, value_number, value_date, value_file, created_at) 
                    VALUES (:category_id, :field_id, :value_text, :value_number, :value_date, :value_file, NOW())
                ";
            }

            $stmt = $this->query($query, $data);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al guardar valor: " . $e->getMessage());
        }
    }

    /**
     * Eliminar valor de campo para una categoría
     * @param int $categoryId ID de la categoría
     * @param int $fieldId ID del campo
     * @return bool True si se eliminó correctamente
     */
    public function deleteFieldValue($categoryId, $fieldId)
    {
        try {
            $query = "DELETE FROM category_field_values WHERE category_id = :category_id AND field_id = :field_id";
            $stmt = $this->query($query, [
                ':category_id' => $categoryId,
                ':field_id' => $fieldId
            ]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al eliminar valor: " . $e->getMessage());
        }
    }

    /**
     * Obtener todos los valores de un campo específico
     * @param int $fieldId ID del campo
     * @return array Valores del campo en todas las categorías
     */
    public function getFieldValues($fieldId)
    {
        try {
            $query = "
                SELECT 
                    cfv.*,
                    c.name as category_name,
                    cf.field_type
                FROM category_field_values cfv
                INNER JOIN categories c ON cfv.category_id = c.id
                INNER JOIN category_fields cf ON cfv.field_id = cf.id
                WHERE cfv.field_id = :field_id
                ORDER BY c.name ASC
            ";
            $stmt = $this->query($query, [':field_id' => $fieldId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener valores del campo: " . $e->getMessage());
        }
    }

    /**
     * Verificar si un campo está siendo usado
     * @param int $fieldId ID del campo
     * @return bool True si está siendo usado
     */
    public function isFieldInUse($fieldId)
    {
        try {
            $query = "SELECT COUNT(*) as count FROM category_field_values WHERE field_id = :field_id";
            $stmt = $this->query($query, [':field_id' => $fieldId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] > 0;
        } catch (PDOException $e) {
            throw new Exception("Error al verificar uso del campo: " . $e->getMessage());
        }
    }

    /**
     * Eliminar campo y todos sus valores
     * @param int $fieldId ID del campo
     * @return bool True si se eliminó correctamente
     */
    public function deleteFieldWithValues($fieldId)
    {
        try {
            // Iniciar transacción
            $this->conn->beginTransaction();

            // Eliminar valores del campo
            $query = "DELETE FROM category_field_values WHERE field_id = :field_id";
            $stmt = $this->query($query, [':field_id' => $fieldId]);

            // Eliminar el campo
            $deleted = $this->delete($fieldId);

            // Confirmar transacción
            $this->conn->commit();
            return $deleted;
        } catch (PDOException $e) {
            // Revertir transacción
            $this->conn->rollBack();
            throw new Exception("Error al eliminar campo: " . $e->getMessage());
        }
    }
}
