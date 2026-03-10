<?php
require_once __DIR__ . '/../includes/session.php';
$carritoCount = estaLogueado() && esCliente() ? contarCarrito() : 0;
$usuario      = usuarioActual();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'APEX TECH' ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Estilos propios -->
    <link href="/ApexTech/assets/css/style.css" rel="stylesheet">
</head>

<body>

    <!-- ═══════════════════════════════════════════════════════════
     NAVBAR PRINCIPAL
════════════════════════════════════════════════════════════ -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top shadow">
        <div class="container">

            <!-- Logo -->
            <a class="navbar-brand fw-bold fs-4" href="/ApexTech/index.php">
                <i class="bi bi-cpu-fill text-primary"></i>
                <span class="text-white">APEX</span><span class="text-primary">TECH</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarMain">

                <!-- Buscador -->
                <form class="d-flex mx-auto" style="width:35%;" action="/ApexTech/index.php" method="GET">
                    <input class="form-control me-2 rounded-pill" type="search" name="buscar"
                        placeholder="Buscar productos..." value="<?= htmlspecialchars($_GET['buscar'] ?? '') ?>">
                    <button class="btn btn-primary rounded-pill px-3" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </form>

                <!-- Links de navegación -->
                <ul class="navbar-nav ms-auto align-items-center gap-1">

                    <li class="nav-item">
                        <a class="nav-link" href="/ApexTech/index.php">
                            <i class="bi bi-house"></i> Inicio
                        </a>
                    </li>

                    <?php if (estaLogueado()): ?>

                        <?php if (esCliente()): ?>
                            <!-- Carrito -->
                            <li class="nav-item">
                                <a class="nav-link position-relative" href="/ApexTech/cliente/carrito.php">
                                    <i class="bi bi-cart3 fs-5"></i>
                                    <?php if ($carritoCount > 0): ?>
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary">
                                            <?= $carritoCount ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            </li>

                            <!-- Mi cuenta dropdown -->
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                    <i class="bi bi-person-circle"></i> <?= htmlspecialchars($usuario['nombre']) ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="/ApexTech/cliente/mi-cuenta.php">
                                            <i class="bi bi-person"></i> Mi Cuenta</a></li>
                                    <li><a class="dropdown-item" href="/ApexTech/cliente/mis-pedidos.php">
                                            <i class="bi bi-bag"></i> Mis Pedidos</a></li>
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li><a class="dropdown-item text-danger" href="/ApexTech/auth/logout.php">
                                            <i class="bi bi-box-arrow-right"></i> Cerrar Sesión</a></li>
                                </ul>
                            </li>

                        <?php elseif (esAdmin()): ?>
                            <!-- Link al panel admin -->
                            <li class="nav-item">
                                <a class="nav-link" href="/ApexTech/admin/index.php">
                                    <i class="bi bi-speedometer2"></i> Panel Admin
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link text-danger" href="/ApexTech/auth/logout.php">
                                    <i class="bi bi-box-arrow-right"></i> Salir
                                </a>
                            </li>
                        <?php endif; ?>

                    <?php else: ?>
                        <!-- Sin sesión -->
                        <li class="nav-item">
                            <a class="btn btn-outline-light btn-sm rounded-pill px-3 me-1"
                                href="/ApexTech/auth/login.php">
                                <i class="bi bi-box-arrow-in-right"></i> Ingresar
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-primary btn-sm rounded-pill px-3"
                                href="/ApexTech/auth/registro.php">
                                <i class="bi bi-person-plus"></i> Registrarse
                            </a>
                        </li>
                    <?php endif; ?>

                </ul>
            </div>
        </div>
    </nav>

    <!-- Espaciado bajo navbar fijo -->
    <div style="margin-top: 70px;"></div>