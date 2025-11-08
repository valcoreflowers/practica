<?php

/**
 * API Router - Sistema M2M
 * 
 * Enrutador principal de la API que maneja todas las rutas REST
 * Basado en los controladores y modelos existentes del sistema
 * 
 * @version 1.0
 * @author Carlos Duron
 */

// ========== CONFIGURACIÓN DE HEADERS ==========
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ========== CONFIGURACIÓN DE RUTA ==========
$request = $_SERVER['REQUEST_URI'];
$path = parse_url($request, PHP_URL_PATH);
$path = str_replace('/m2m_system/api', '', $path);
$method = $_SERVER['REQUEST_METHOD'];

// Limpiar path de slashes adicionales
$path = '/' . trim($path, '/');
if ($path === '/') $path = '';

// ========== MANEJO DE ERRORES GLOBAL ==========
try {
    // ========== RUTAS DE PROYECTOS ==========
    if (preg_match('#^/projects#', $path)) {
        require_once __DIR__ . '/controllers/ProjectController.php';
        $controller = new ProjectController();

        switch (true) {
            // GET /projects - Obtener todos los proyectos
            case ($path === '/projects' && $method === 'GET'):
                $controller->getProjects();
                break;

            // GET /projects/{id} - Obtener proyecto específico
            case (preg_match('#^/projects/(\d+)$#', $path, $matches) && $method === 'GET'):
                $controller->getProject($matches[1]);
                break;

            // GET /projects/{id}/categories - Obtener categorías de un proyecto
            case (preg_match('#^/projects/(\d+)/categories$#', $path, $matches) && $method === 'GET'):
                $controller->getProjectCategories($matches[1]);
                break;

            // GET /projects/{id}/notes - Obtener notas de un proyecto
            case (preg_match('#^/projects/(\d+)/notes$#', $path, $matches) && $method === 'GET'):
                $controller->getNotes($matches[1]);
                break;

            // POST /projects - Crear nuevo proyecto
            case ($path === '/projects' && $method === 'POST'):
                $controller->createProjectWithCategories();
                break;
            // POST /projects/{id}/notes - Agregar nota a proyecto
            case (preg_match('#^/projects/(\d+)/notes$#', $path, $matches) && $method === 'POST'):
                $controller->addNote($matches[1]);
                break;

            // PUT /projects/{id} - Actualizar proyecto
            case (preg_match('#^/projects/(\d+)$#', $path, $matches) && $method === 'PUT'):
                $controller->updateProject($matches[1]);
                break;

            // DELETE /projects/{id} - Eliminar proyecto
            case (preg_match('#^/projects/(\d+)$#', $path, $matches) && $method === 'DELETE'):
                $controller->deleteProject($matches[1]);
                break;

            default:
                throw new Exception("Ruta de proyecto no encontrada: {$method} {$path}");
        }

        // ========== RUTAS DE CATEGORÍAS ==========
    } elseif (preg_match('#^/categories#', $path)) {
        require_once __DIR__ . '/controllers/CategoryController.php';
        $controller = new CategoryController();

        switch (true) {
            // GET /categories - Obtener todas las categorías (con filtros opcionales)
            case ($path === '/categories' && $method === 'GET'):
                $controller->getCategories();
                break;

            // GET /categories/{id} - Obtener categoría específica
            case (preg_match('#^/categories/(\d+)$#', $path, $matches) && $method === 'GET'):
                $controller->getCategory($matches[1]);
                break;

            // GET /categories/{id}/fields - Obtener campos de una categoría
            case (preg_match('#^/categories/(\d+)/fields$#', $path, $matches) && $method === 'GET'):
                require_once __DIR__ . '/controllers/CategoryFieldController.php';
                $fieldController = new CategoryFieldController();
                $fieldController->getFieldsByCategory($matches[1]);
                break;

            // GET /categories/{id}/notes - Obtener notas de una categoría
            case (preg_match('#^/categories/(\d+)/notes$#', $path, $matches) && $method === 'GET'):
                $controller->getNotes($matches[1]);
                break;

            // GET /categories/{id}/deliverables - Obtener entregables de una categoría
            case (preg_match('#^/categories/(\d+)/deliverables$#', $path, $matches) && $method === 'GET'):
                $controller->getDeliverables($matches[1]);
                break;

            // POST /categories - Crear nueva categoría
            case ($path === '/categories' && $method === 'POST'):
                $controller->createCategory();
                break;

            // POST /categories/{id}/assign-user - Asignar usuario a categoría
            case (preg_match('#^/categories/(\d+)/assign-user$#', $path, $matches) && $method === 'POST'):
                $controller->assignUser($matches[1]);
                break;

            // POST /categories/{id}/notes - Agregar nota a categoría
            case (preg_match('#^/categories/(\d+)/notes$#', $path, $matches) && $method === 'POST'):
                $controller->addNote($matches[1]);
                break;

            // POST /categories/{id}/deliverables - Agregar entregable a categoría
            case (preg_match('#^/categories/(\d+)/deliverables$#', $path, $matches) && $method === 'POST'):
                $controller->addDeliverable($matches[1]);
                break;

            // PUT /categories/{id} - Actualizar categoría
            case (preg_match('#^/categories/(\d+)$#', $path, $matches) && $method === 'PUT'):
                $controller->updateCategory($matches[1]);
                break;

            // PUT /categories/{id}/status - Actualizar estado de categoría
            case (preg_match('#^/categories/(\d+)/status$#', $path, $matches) && $method === 'PUT'):
                $controller->updateStatus($matches[1]);
                break;

            // DELETE /categories/{id} - Eliminar categoría
            case (preg_match('#^/categories/(\d+)$#', $path, $matches) && $method === 'DELETE'):
                $controller->deleteCategory($matches[1]);
                break;

            // DELETE /categories/{id}/remove-user/{userId} - Remover usuario de categoría
            case (preg_match('#^/categories/(\d+)/remove-user/(\d+)$#', $path, $matches) && $method === 'DELETE'):
                $controller->removeUser($matches[1], $matches[2]);
                break;

            default:
                throw new Exception("Ruta de categoría no encontrada: {$method} {$path}");
        }

        // ========== RUTAS DE CAMPOS DE CATEGORÍA ==========
    } elseif (preg_match('#^/category-fields#', $path)) {
        require_once __DIR__ . '/controllers/CategoryFieldController.php';
        $controller = new CategoryFieldController();

        switch (true) {
            // GET /category-fields - Obtener todos los campos
            case ($path === '/category-fields' && $method === 'GET'):
                $controller->getFields();
                break;

            // POST /category-fields - Crear nuevo campo
            case ($path === '/category-fields' && $method === 'POST'):
                $controller->createField();
                break;

            // POST /category-fields/save-value - Guardar valor de campo
            case ($path === '/category-fields/save-value' && $method === 'POST'):
                $controller->saveFieldValue();
                break;

            // DELETE /category-fields/{id} - Eliminar campo
            case (preg_match('#^/category-fields/(\d+)$#', $path, $matches) && $method === 'DELETE'):
                $controller->deleteField($matches[1]);
                break;

            default:
                throw new Exception("Ruta de campo no encontrada: {$method} {$path}");
        }

        // ========== RUTAS DE USUARIOS ==========
    } elseif (preg_match('#^/users#', $path)) {
        require_once __DIR__ . '/controllers/UserController.php';
        $controller = new UserController();

        switch (true) {
            // GET /users - Obtener todos los usuarios
            case ($path === '/users' && $method === 'GET'):
                $controller->getUsers();
                break;

            // GET /users/{id} - Obtener usuario específico
            case (preg_match('#^/users/(\d+)$#', $path, $matches) && $method === 'GET'):
                $controller->getUser($matches[1]);
                break;

            // POST /users - Crear nuevo usuario
            case ($path === '/users' && $method === 'POST'):
                $controller->createUser();
                break;

            // PUT /users/{id} - Actualizar usuario
            case (preg_match('#^/users/(\d+)$#', $path, $matches) && $method === 'PUT'):
                $controller->updateUser($matches[1]);
                break;

            // DELETE /users/{id} - Eliminar usuario
            case (preg_match('#^/users/(\d+)$#', $path, $matches) && $method === 'DELETE'):
                $controller->deleteUser($matches[1]);
                break;

            default:
                throw new Exception("Ruta de usuario no encontrada: {$method} {$path}");
        }

        // ========== RUTAS DE DOCUMENTOS ==========
    } elseif (preg_match('#^/documents#', $path)) {
        require_once __DIR__ . '/controllers/DocumentController.php';
        $controller = new DocumentController();

        switch (true) {
            // GET /documents - Obtener todos los documentos
            case ($path === '/documents' && $method === 'GET'):
                $controller->getDocuments();
                break;

            // GET /documents/{id} - Obtener documento específico
            case (preg_match('#^/documents/(\d+)$#', $path, $matches) && $method === 'GET'):
                $controller->getDocument($matches[1]);
                break;

            // POST /documents - Crear nuevo documento
            case ($path === '/documents' && $method === 'POST'):
                $controller->createDocument();
                break;

            // PUT /documents/{id} - Actualizar documento
            case (preg_match('#^/documents/(\d+)$#', $path, $matches) && $method === 'PUT'):
                $controller->updateDocument($matches[1]);
                break;

            // DELETE /documents/{id} - Eliminar documento
            case (preg_match('#^/documents/(\d+)$#', $path, $matches) && $method === 'DELETE'):
                $controller->deleteDocument($matches[1]);
                break;

            default:
                throw new Exception("Ruta de documento no encontrada: {$method} {$path}");
        }

        // ========== RUTAS DE ROLES ==========
    } elseif (preg_match('#^/roles#', $path)) {
        require_once __DIR__ . '/controllers/RoleController.php';
        $controller = new RoleController();

        switch (true) {
            // GET /roles - Obtener todos los roles
            case ($path === '/roles' && $method === 'GET'):
                $controller->getRoles();
                break;

            // GET /roles/{id} - Obtener rol específico
            case (preg_match('#^/roles/(\d+)$#', $path, $matches) && $method === 'GET'):
                $controller->getRole($matches[1]);
                break;

            // POST /roles - Crear nuevo rol
            case ($path === '/roles' && $method === 'POST'):
                $controller->createRole();
                break;

            // PUT /roles/{id} - Actualizar rol
            case (preg_match('#^/roles/(\d+)$#', $path, $matches) && $method === 'PUT'):
                $controller->updateRole($matches[1]);
                break;

            // DELETE /roles/{id} - Eliminar rol
            case (preg_match('#^/roles/(\d+)$#', $path, $matches) && $method === 'DELETE'):
                $controller->deleteRole($matches[1]);
                break;

            default:
                throw new Exception("Ruta de rol no encontrada: {$method} {$path}");
        }

        // ========== RUTAS DEL DASHBOARD ==========
    } elseif (preg_match('#^/dashboard#', $path)) {
        require_once __DIR__ . '/controllers/DashboardController.php';
        $controller = new DashboardController();

        switch (true) {
            // GET /dashboard/stats - Estadísticas del dashboard
            case ($path === '/dashboard/stats' && $method === 'GET'):
                $controller->getStats();
                break;

            // GET /dashboard/alerts - Alertas del dashboard
            case ($path === '/dashboard/alerts' && $method === 'GET'):
                $controller->getAlerts();
                break;

            // GET /dashboard/recent-projects - Proyectos recientes
            case ($path === '/dashboard/recent-projects' && $method === 'GET'):
                $controller->getRecentProjects();
                break;

            default:
                throw new Exception("Ruta de dashboard no encontrada: {$method} {$path}");
        }

        // ========== RUTA DE INFORMACIÓN DE LA API ==========
    } elseif ($path === '' || $path === '/') {
        // GET / - Información general de la API
        if ($method === 'GET') {
            echo json_encode([
                'success' => true,
                'message' => 'API Carlos Duron funcionando correctamente',
                'version' => '1.0',
                'timestamp' => date('Y-m-d H:i:s'),
                'endpoints' => [
                    'projects' => [
                        'GET /projects' => 'Obtener todos los proyectos',
                        'GET /projects/{id}' => 'Obtener proyecto específico',
                        'GET /projects/{id}/categories' => 'Obtener categorías del proyecto',
                        'GET /projects/{id}/notes' => 'Obtener notas del proyecto',
                        'POST /projects' => 'Crear nuevo proyecto',
                        'POST /projects/{id}/notes' => 'Agregar nota al proyecto',
                        'PUT /projects/{id}' => 'Actualizar proyecto',
                        'DELETE /projects/{id}' => 'Eliminar proyecto'
                    ],
                    'categories' => [
                        'GET /categories' => 'Obtener todas las categorías',
                        'GET /categories/{id}' => 'Obtener categoría específica',
                        'GET /categories/{id}/fields' => 'Obtener campos de la categoría',
                        'GET /categories/{id}/notes' => 'Obtener notas de la categoría',
                        'GET /categories/{id}/deliverables' => 'Obtener entregables',
                        'POST /categories' => 'Crear nueva categoría',
                        'POST /categories/{id}/assign-user' => 'Asignar usuario',
                        'POST /categories/{id}/notes' => 'Agregar nota',
                        'POST /categories/{id}/deliverables' => 'Agregar entregable',
                        'PUT /categories/{id}' => 'Actualizar categoría',
                        'PUT /categories/{id}/status' => 'Actualizar estado',
                        'DELETE /categories/{id}' => 'Eliminar categoría',
                        'DELETE /categories/{id}/remove-user/{userId}' => 'Remover usuario'
                    ],
                    'category-fields' => [
                        'GET /category-fields' => 'Obtener todos los campos',
                        'POST /category-fields' => 'Crear nuevo campo',
                        'POST /category-fields/save-value' => 'Guardar valor de campo',
                        'DELETE /category-fields/{id}' => 'Eliminar campo'
                    ],
                    'users' => [
                        'GET /users' => 'Obtener todos los usuarios',
                        'GET /users/{id}' => 'Obtener usuario específico',
                        'POST /users' => 'Crear nuevo usuario',
                        'PUT /users/{id}' => 'Actualizar usuario',
                        'DELETE /users/{id}' => 'Eliminar usuario'
                    ],
                    'documents' => [
                        'GET /documents' => 'Obtener todos los documentos',
                        'GET /documents/{id}' => 'Obtener documento específico',
                        'POST /documents' => 'Crear nuevo documento',
                        'PUT /documents/{id}' => 'Actualizar documento',
                        'DELETE /documents/{id}' => 'Eliminar documento'
                    ],
                    'roles' => [
                        'GET /roles' => 'Obtener todos los roles',
                        'GET /roles/{id}' => 'Obtener rol específico',
                        'POST /roles' => 'Crear nuevo rol',
                        'PUT /roles/{id}' => 'Actualizar rol',
                        'DELETE /roles/{id}' => 'Eliminar rol'
                    ],
                    'dashboard' => [
                        'GET /dashboard/stats' => 'Estadísticas del dashboard',
                        'GET /dashboard/alerts' => 'Alertas y notificaciones',
                        'GET /dashboard/recent-projects' => 'Proyectos recientes'
                    ]
                ]
            ]);
        } else {
            throw new Exception("Método no permitido para la ruta raíz");
        }

        // ========== RUTA NO ENCONTRADA ==========
    } else {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Endpoint no encontrado',
            'path' => $path,
            'method' => $method,
            'suggestion' => 'Consulta GET / para ver todos los endpoints disponibles'
        ]);
    }
} catch (Exception $e) {
    // ========== MANEJO DE ERRORES ==========
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'path' => $path ?? 'unknown',
        'method' => $method ?? 'unknown',
        'timestamp' => date('Y-m-d H:i:s'),
        'error_code' => $e->getCode()
    ]);

    // Log del error para debugging
    error_log("API Error: {$e->getMessage()} in {$e->getFile()}:{$e->getLine()}");
}
