<?php
// ============================================================
// MANEJO DE SESIONES - APEX TECH
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Helpers de sesión ──────────────────────────────────────

function estaLogueado(): bool
{
    return isset($_SESSION['usuario_id']);
}

function esAdmin(): bool
{
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin';
}

function esCliente(): bool
{
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'cliente';
}

function usuarioActual(): array
{
    return [
        'id'     => $_SESSION['usuario_id'] ?? null,
        'nombre' => $_SESSION['nombre']     ?? '',
        'rol'    => $_SESSION['rol']        ?? '',
    ];
}

// ── Protección de rutas ────────────────────────────────────

function requiereLogin(string $redirect = '/ApexTech/auth/login.php'): void
{
    if (!estaLogueado()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: $redirect");
        exit;
    }
}

function requiereAdmin(string $redirect = '/ApexTech/auth/login.php'): void
{
    if (!esAdmin()) {
        header("Location: $redirect");
        exit;
    }
}

function requiereCliente(string $redirect = '/ApexTech/auth/login.php'): void
{
    if (!esCliente()) {
        header("Location: $redirect");
        exit;
    }
}

// ── Carrito en sesión ──────────────────────────────────────

function obtenerCarrito(): array
{
    return $_SESSION['carrito'] ?? [];
}

function contarCarrito(): int
{
    $carrito = obtenerCarrito();
    return array_sum(array_column($carrito, 'cantidad'));
}

function agregarAlCarrito(int $variante_id, int $cantidad = 1): void
{
    if (!isset($_SESSION['carrito'][$variante_id])) {
        $_SESSION['carrito'][$variante_id] = ['variante_id' => $variante_id, 'cantidad' => 0];
    }
    $_SESSION['carrito'][$variante_id]['cantidad'] += $cantidad;
}

function eliminarDelCarrito(int $variante_id): void
{
    unset($_SESSION['carrito'][$variante_id]);
}

function limpiarCarrito(): void
{
    $_SESSION['carrito'] = [];
}
