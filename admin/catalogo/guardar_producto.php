<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
requiereAdmin();

$db = getDB();

$nombre      = trim($_POST['nombre']      ?? '');
$descripcion = trim($_POST['descripcion'] ?? '');
$precio_base = (float)($_POST['precio_base'] ?? 0);
$categoria_id = (int)($_POST['categoria_id'] ?? 0);
$marca_id    = (int)($_POST['marca_id']    ?? 0);
$imagen_url  = trim($_POST['imagen_url']  ?? '');

if (!$nombre || !$categoria_id || !$marca_id || $precio_base <= 0) {
    header('Location: productos.php?msg=error');
    exit;
}

$stmt = $db->prepare("
    INSERT INTO productos (nombre, descripcion, precio_base, categoria_id, marca_id, imagen_url)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->execute([$nombre, $descripcion, $precio_base, $categoria_id, $marca_id, $imagen_url ?: null]);
header('Location: productos.php?msg=creado');
exit;
