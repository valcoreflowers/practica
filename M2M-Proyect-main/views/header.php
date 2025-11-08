<?php
$pageTitle = $pageTitle ?? 'Sistema de Gestión de Proyectos';

function renderSidebarMenu(): string
{
    return '
        <div class="d-flex align-items-center px-3 py-2 border-bottom border-secondary-subtle">
            <span class="fs-5 fw-bold text-white">M2M Admin</span>
        </div>
        <ul class="nav nav-pills flex-column mb-auto px-2 py-2">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link text-white">
                    <i class="fa-solid fa-gauge-high me-2"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="projects.php" class="nav-link text-white">
                    <i class="fa-solid fa-diagram-project me-2"></i> Proyectos
                </a>
            </li>
            <li>
                <a href="#" class="nav-link text-white">
                    <i class="fa-solid fa-users me-2"></i> Usuarios
                </a>
            </li>
            <li>
                <a href="#" class="nav-link text-white">
                    <i class="fa-solid fa-gear me-2"></i> Configuración
                </a>
            </li>
        </ul>
        <div class="mt-auto px-3 pb-3">
            <a href="index.php" class="btn btn-outline-light w-100">
                <i class="fa-solid fa-right-from-brain me-2"></i> Salir
            </a>
        </div>
    ';
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?? 'M2M System' ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Notyf CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="bg-light">
    <!-- Navbar superior -->
    <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top">
        <div class="container-fluid">
            <button id="sidebarToggle" class="btn btn-outline-primary d-none d-lg-inline-flex ms-2" type="button" aria-pressed="false" aria-label="Alternar sidebar">
                <i class="fa-solid fa-bars"></i>
            </button>
            <button class="btn btn-outline-primary d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" aria-controls="sidebarOffcanvas">
                <i class="fa-solid fa-bars"></i>
            </button>
            <a class="navbar-brand ms-2" href="/m2m_system/dashboard.php">
                <i class="fa-solid fa-layer-group me-2 text-primary"></i> <?= htmlspecialchars($pageTitle) ?>
            </a>
            <div class="ms-auto d-flex align-items-center gap-2">
                <form class="d-none d-md-flex" role="search" onsubmit="return false;">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input class="form-control" type="search" placeholder="Buscar..." aria-label="Buscar">
                    </div>
                </form>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fa-solid fa-user"></i> Admin
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-id-badge me-2"></i> Perfil</a></li>
                        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-gear me-2"></i> Ajustes</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item" href="/m2m_system/index.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Cerrar sesión</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Offcanvas Sidebar (móvil) -->
    <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
        <div class="offcanvas-header border-bottom border-secondary-subtle">
            <h5 class="offcanvas-title" id="sidebarOffcanvasLabel">Menú</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <?= renderSidebarMenu(); ?>
        </div>
    </div>

    <!-- Layout principal -->
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar (desktop) -->
            <aside class="col-lg-2 d-none d-lg-block bg-dark text-white min-vh-100 sidebar">
                <div class="d-flex flex-column h-100">
                    <?= renderSidebarMenu(); ?>
                </div>
            </aside>

            <!-- Main -->
            <main class="col-12 col-lg-10 py-4 layout-main">