<?php
require_once __DIR__ . '/../DBconnection.php';

/**
 * Clase base para todos los modelos
 * Proporciona funcionalidades comunes como CRUD básico y conexión a BD
 */
abstract class BaseModel
{
    protected $conn;
    protected $table;

    /**
     * Constructor - Establece conexión a la base de datos
     */
    public function __construct()
    {
        $database = new DBConnection();
        $this->conn = $database->connect();
    }

    /**
     * Obtener todos los registros de la tabla
     * @param string $orderBy Columna para ordenar
     * @param string $order Dirección del orden (ASC/DESC)
     * @return array Lista de registros
     */
    public function getAll($orderBy = 'id', $order = 'DESC')
    {
        try {
            $query = "SELECT * FROM " . $this->table . " ORDER BY {$orderBy} {$order}";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener registros: " . $e->getMessage());
        }
    }

    /**
     * Obtener un registro por ID
     * @param int $id ID del registro
     * @return array|false Registro encontrado o false
     */
    public function getById($id)
    {
        try {
            $query = "SELECT * FROM " . $this->table . " WHERE id = :id LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Error al obtener registro: " . $e->getMessage());
        }
    }

    /**
     * Crear un nuevo registro
     * @param array $data Datos del registro
     * @return int ID del registro creado
     */
    public function create($data)
    {
        try {
            // Agregar timestamps automáticamente si existen en la tabla
            $tableColumns = $this->getTableColumns();
            if (in_array('created_at', $tableColumns) && !isset($data['created_at'])) {
                $data['created_at'] = date('Y-m-d H:i:s');
            }
            if (in_array('updated_at', $tableColumns) && !isset($data['updated_at'])) {
                $data['updated_at'] = date('Y-m-d H:i:s');
            }

            // Filtrar solo las columnas que existen en la tabla
            $data = $this->filterValidColumns($data);

            $columns = implode(',', array_keys($data));
            $placeholders = ':' . implode(', :', array_keys($data));

            $query = "INSERT INTO " . $this->table . " ($columns) VALUES ($placeholders)";
            $stmt = $this->conn->prepare($query);

            foreach ($data as $key => $value) {
                $stmt->bindValue(':' . $key, $value);
            }

            $stmt->execute();
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            throw new Exception("Error al crear registro: " . $e->getMessage());
        }
    }

    /**
     * Actualizar un registro existente
     * @param int $id ID del registro
     * @param array $data Datos a actualizar
     * @return bool True si se actualizó correctamente
     */
    public function update($id, $data)
    {
        try {
            // Agregar timestamp de actualización si existe en la tabla
            $tableColumns = $this->getTableColumns();
            if (in_array('updated_at', $tableColumns)) {
                $data['updated_at'] = date('Y-m-d H:i:s');
            }

            // Filtrar solo las columnas que existen en la tabla
            $data = $this->filterValidColumns($data);

            if (empty($data)) {
                throw new Exception("No hay datos válidos para actualizar");
            }

            $set = '';
            foreach ($data as $key => $value) {
                $set .= $key . ' = :' . $key . ', ';
            }
            $set = rtrim($set, ', ');

            $query = "UPDATE " . $this->table . " SET $set WHERE id = :id";
            $stmt = $this->conn->prepare($query);

            foreach ($data as $key => $value) {
                $stmt->bindValue(':' . $key, $value);
            }
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            throw new Exception("Error al actualizar registro: " . $e->getMessage());
        }
    }

    /**
     * Eliminar un registro
     * @param int $id ID del registro
     * @return bool True si se eliminó correctamente
     */
    public function delete($id)
    {
        try {
            $query = "DELETE FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            throw new Exception("Error al eliminar registro: " . $e->getMessage());
        }
    }

    /**
     * Filtrar solo las columnas válidas de la tabla
     * @param array $data Datos de entrada
     * @return array Datos filtrados
     */
    protected function filterValidColumns($data)
    {
        $validColumns = $this->getTableColumns();
        return array_intersect_key($data, array_flip($validColumns));
    }

    /**
     * Obtener las columnas de la tabla
     * @return array Lista de columnas
     */
    protected function getTableColumns()
    {
        static $columns = [];
        if (!isset($columns[$this->table])) {
            try {
                $query = "DESCRIBE " . $this->table;
                $stmt = $this->conn->prepare($query);
                $stmt->execute();
                $columns[$this->table] = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } catch (PDOException $e) {
                throw new Exception("Error al obtener columnas de la tabla: " . $e->getMessage());
            }
        }
        return $columns[$this->table];
    }

    /**
     * Ejecutar consulta personalizada
     * @param string $sql Consulta SQL
     * @param array $params Parámetros
     * @return PDOStatement Resultado de la consulta
     */
    protected function query($sql, $params = [])
    {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new Exception("Error en consulta: " . $e->getMessage());
        }
    }
}
