<?php
include_once __DIR__ . '/../models/Document.php';

/**
 * Controlador de Documentos
 * Gestiona documentos y versiones para categorías
 */
class DocumentController
{
    private $documentModel;

    public function __construct()
    {
        $this->documentModel = new Document();
    }

    /**
     * Obtener todos los documentos
     * GET /documents
     */
    public function getDocuments()
    {
        try {
            $documents = $this->documentModel->getAll();
            $this->jsonResponse(['success' => true, 'data' => $documents]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Obtener un documento específico
     * GET /documents/{id}
     */
    public function getDocument($id)
    {
        try {
            $document = $this->documentModel->getById($id);
            if (!$document) {
                $this->jsonResponse(['success' => false, 'message' => 'Documento no encontrado'], 404);
                return;
            }
            $this->jsonResponse(['success' => true, 'data' => $document]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Crear nuevo documento
     * POST /documents
     */
    public function createDocument()
    {
        try {
            $input = $this->getJsonInput();
            
            if (empty($input['name']) || empty($input['category_id'])) {
                $this->jsonResponse(['success' => false, 'message' => 'Nombre y categoría son requeridos'], 400);
                return;
            }

            $id = $this->documentModel->create($input);
            $this->jsonResponse([
                'success' => true, 
                'message' => 'Documento creado exitosamente',
                'id' => $id
            ]);
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Actualizar documento
     * PUT /documents/{id}
     */
    public function updateDocument($id)
    {
        try {
            $input = $this->getJsonInput();
            $success = $this->documentModel->update($id, $input);
            
            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Documento actualizado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo actualizar el documento'], 400);
            }
        } catch (Exception $e) {
            $this->jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Eliminar documento
     * DELETE /documents/{id}
     */
    public function deleteDocument($id)
    {
        try {
            $success = $this->documentModel->delete($id);
            
            if ($success) {
                $this->jsonResponse(['success' => true, 'message' => 'Documento eliminado exitosamente']);
            } else {
                $this->jsonResponse(['success' => false, 'message' => 'No se pudo eliminar el documento'], 400);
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