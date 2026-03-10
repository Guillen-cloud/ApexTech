<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
requiereAdmin();

$paginaActiva = $paginaActiva ?? '';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Admin — APEX TECH' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: #f0f2f5;
        }

        .sidebar {
            width: 220px;
            height: 100vh;
            background: #1a1a2e;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .sidebar .brand {
            padding: 14px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, .1);
            font-size: 1.1rem;
            font-weight: 800;
            flex-shrink: 0;
        }

        .sidebar .nav-link {
            color: rgba(255, 255, 255, .65);
            padding: 7px 14px;
            border-radius: 8px;
            margin: 1px 8px;
            font-size: .85rem;
            transition: .2s;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: rgba(255, 255, 255, .1);
            color: #fff;
        }

        .sidebar .nav-link .bi {
            width: 20px;
        }

        .sidebar .nav-section {
            color: rgba(255, 255, 255, .3);
            font-size: .68rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 10px 20px 3px;
        }

        /* Scrollbar sidebar */
        .sidebar nav::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar nav::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar nav::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, .15);
            border-radius: 4px;
        }

        .sidebar nav::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, .30);
        }

        .main-content {
            margin-left: 220px;
            min-height: 100vh;
        }

        .topbar {
            background: #fff;
            padding: 12px 25px;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .stat-card {
            background: #fff;
            border-radius: 14px;
            padding: 20px 24px;
            border: none;
            transition: transform .2s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .table th {
            font-size: .8rem;
            text-transform: uppercase;
            color: #6c757d;
        }

        .badge-estado-pendiente {
            background: #fff3cd;
            color: #856404;
        }

        .badge-estado-confirmado {
            background: #cff4fc;
            color: #055160;
        }

        .badge-estado-enviado {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-estado-entregado {
            background: #d4edda;
            color: #155724;
        }

        .badge-estado-cancelado {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>

<body>

    <!-- ═══ SIDEBAR ══════════════════════════════════════════════ -->
    <div class="sidebar">
        <div class="brand text-white">
            <i class="bi bi-cpu-fill text-primary"></i>
            APEX<span class="text-primary">TECH</span>
            <div style="font-size:.65rem;color:rgba(255,255,255,.4);font-weight:400;">Panel Administrador</div>
        </div>

        <nav class="flex-grow-1 py-2" style="overflow-y:auto;overflow-x:hidden;">
            <div class="nav-section">Principal</div>
            <a href="/ApexTech/admin/index.php"
                class="nav-link <?= $paginaActiva === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2 me-2"></i>Dashboard
            </a>

            <div class="nav-section">Tienda</div>
            <a href="/ApexTech/admin/catalogo/productos.php"
                class="nav-link <?= $paginaActiva === 'productos' ? 'active' : '' ?>">
                <i class="bi bi-box-seam me-2"></i>Productos
            </a>
            <a href="/ApexTech/admin/catalogo/categorias.php"
                class="nav-link <?= $paginaActiva === 'categorias' ? 'active' : '' ?>">
                <i class="bi bi-tags me-2"></i>Categorías
            </a>
            <a href="/ApexTech/admin/catalogo/marcas.php"
                class="nav-link <?= $paginaActiva === 'marcas' ? 'active' : '' ?>">
                <i class="bi bi-award me-2"></i>Marcas
            </a>
            <a href="/ApexTech/admin/inventario/stock.php"
                class="nav-link <?= $paginaActiva === 'inventario' ? 'active' : '' ?>">
                <i class="bi bi-archive me-2"></i>Inventario
            </a>

            <div class="nav-section">Ventas</div>
            <a href="/ApexTech/admin/pedidos/lista.php"
                class="nav-link <?= $paginaActiva === 'pedidos' ? 'active' : '' ?>">
                <i class="bi bi-bag me-2"></i>Pedidos
            </a>
            <a href="/ApexTech/admin/pagos/lista.php"
                class="nav-link <?= $paginaActiva === 'pagos' ? 'active' : '' ?>">
                <i class="bi bi-credit-card me-2"></i>Pagos
            </a>
            <a href="/ApexTech/admin/envios/lista.php"
                class="nav-link <?= $paginaActiva === 'envios' ? 'active' : '' ?>">
                <i class="bi bi-truck me-2"></i>Envíos
            </a>
            <a href="/ApexTech/admin/facturacion/lista.php"
                class="nav-link <?= $paginaActiva === 'facturacion' ? 'active' : '' ?>">
                <i class="bi bi-receipt me-2"></i>Facturación
            </a>
            <a href="/ApexTech/admin/cupones/lista.php"
                class="nav-link <?= $paginaActiva === 'cupones' ? 'active' : '' ?>">
                <i class="bi bi-tag me-2"></i>Cupones
            </a>

            <div class="nav-section">Clientes</div>
            <a href="/ApexTech/admin/clientes/lista.php"
                class="nav-link <?= $paginaActiva === 'clientes' ? 'active' : '' ?>">
                <i class="bi bi-people me-2"></i>Clientes
            </a>

            <div class="nav-section">Reportes</div>
            <a href="/ApexTech/admin/reportes/index.php"
                class="nav-link <?= $paginaActiva === 'reportes' ? 'active' : '' ?>">
                <i class="bi bi-bar-chart me-2"></i>Reportes
            </a>
        </nav>

        <!-- Pie del sidebar -->
        <div class="p-2 border-top" style="border-color:rgba(255,255,255,.1) !important;flex-shrink:0;">
            <div class="d-flex align-items-center gap-2">
                <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center"
                    style="width:34px;height:34px;">
                    <i class="bi bi-person-fill text-white small"></i>
                </div>
                <div>
                    <div class="text-white small fw-medium"><?= htmlspecialchars($_SESSION['nombre']) ?></div>
                    <div style="font-size:.7rem;color:rgba(255,255,255,.4);">Administrador</div>
                </div>
                <a href="/ApexTech/auth/logout.php" class="ms-auto text-danger" title="Cerrar sesión">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- ═══ CONTENIDO PRINCIPAL ══════════════════════════════════ -->
    <div class="main-content">
        <div class="topbar">
            <h6 class="mb-0 fw-semibold text-muted"><?= $pageTitle ?? 'Dashboard' ?></h6>
            <div class="d-flex align-items-center gap-3">
                <a href="/ApexTech/index.php" class="btn btn-sm btn-outline-secondary rounded-pill" target="_blank">
                    <i class="bi bi-eye me-1"></i>Ver tienda
                </a>
                <span class="text-muted small"><?= date('d/m/Y H:i') ?></span>
            </div>
        </div>

        <div class="p-4">