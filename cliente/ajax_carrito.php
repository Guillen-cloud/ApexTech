<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$accion = $_POST['accion'] ?? '';

if (!estaLogueado()) {
    echo json_encode(['status' => 'login']);
    exit;
}

$db = getDB();

switch ($accion) {

    case 'agregar':
        $variante_id = (int)($_POST['variante_id'] ?? 0);
        $cantidad    = max(1, (int)($_POST['cantidad'] ?? 1));

        // Verificar stock
        $stmt = $db->prepare("SELECT i.stock_actual FROM inventario i WHERE i.variante_id = ?");
        $stmt->execute([$variante_id]);
        $inv = $stmt->fetch();

        if (!$inv) {
            echo json_encode(['status' => 'error', 'mensaje' => 'Producto no encontrado']);
            exit;
        }

        $en_carrito  = $_SESSION['carrito'][$variante_id]['cantidad'] ?? 0;
        $disponible  = $inv['stock_actual'] - $en_carrito;

        if ($disponible < $cantidad) {
            echo json_encode(['status' => 'error', 'mensaje' => 'Stock insuficiente. Disponible: ' . $disponible]);
            exit;
        }

        agregarAlCarrito($variante_id, $cantidad);
        echo json_encode(['status' => 'ok', 'total' => contarCarrito()]);
        break;

    case 'actualizar':
        $variante_id = (int)($_POST['variante_id'] ?? 0);
        $cantidad    = max(0, (int)($_POST['cantidad'] ?? 0));

        if ($cantidad === 0) {
            eliminarDelCarrito($variante_id);
        } else {
            $_SESSION['carrito'][$variante_id]['cantidad'] = $cantidad;
        }
        echo json_encode(['status' => 'ok', 'total' => contarCarrito()]);
        break;

    case 'eliminar':
        $variante_id = (int)($_POST['variante_id'] ?? 0);
        eliminarDelCarrito($variante_id);
        echo json_encode(['status' => 'ok', 'total' => contarCarrito()]);
        break;

    default:
        echo json_encode(['status' => 'error', 'mensaje' => 'Acción no válida']);
}
