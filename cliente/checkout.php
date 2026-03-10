<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';
requiereLogin();

$db      = getDB();
$carrito = obtenerCarrito();

if (empty($carrito)) {
    header('Location: /ApexTech/cliente/carrito.php');
    exit;
}

// Datos del cliente
$stmt = $db->prepare("
    SELECT c.*, u.nombre, u.apellido, u.email
    FROM clientes c JOIN usuarios u ON u.usuario_id = c.usuario_id
    WHERE u.usuario_id = ?
");
$stmt->execute([$_SESSION['usuario_id']]);
$cliente = $stmt->fetch();

// Direcciones del cliente
$stmt = $db->prepare("SELECT * FROM direcciones WHERE cliente_id = ?");
$stmt->execute([$cliente['cliente_id']]);
$direcciones = $stmt->fetchAll();

// Calcular totales
$ids      = implode(',', array_map('intval', array_keys($carrito)));
$stmt     = $db->query("
    SELECT v.variante_id, p.precio_base, v.precio_adicional, p.nombre,
           v.color, v.capacidad
    FROM variantes v JOIN productos p ON p.producto_id = v.producto_id
    WHERE v.variante_id IN ($ids)
");
$subtotal = 0;
$itemsInfo = [];
foreach ($stmt->fetchAll() as $row) {
    $vid    = $row['variante_id'];
    $qty    = $carrito[$vid]['cantidad'];
    $precio = $row['precio_base'] + $row['precio_adicional'];
    $subtotal += $precio * $qty;
    $itemsInfo[$vid] = array_merge($row, ['cantidad' => $qty, 'precio' => $precio]);
}

// Cupón
$descuento   = 0;
$cuponId     = null;
$cuponValido = null;
if (!empty($_SESSION['cupon_codigo'])) {
    $stmt = $db->prepare("SELECT * FROM cupones WHERE codigo = ? AND activo=1 AND fecha_fin >= CURDATE()");
    $stmt->execute([$_SESSION['cupon_codigo']]);
    $cuponValido = $stmt->fetch();
    if ($cuponValido) {
        $cuponId   = $cuponValido['cupon_id'];
        $descuento = $cuponValido['tipo'] === 'porcentaje'
            ? round($subtotal * ($cuponValido['valor'] / 100), 2)
            : min($cuponValido['valor'], $subtotal);
    }
}
$total = $subtotal - $descuento;

$error = '';

// Procesar el pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dir_id  = (int)($_POST['direccion_id'] ?? 0);
    $metodo  = $_POST['metodo_pago'] ?? '';
    $notas   = trim($_POST['notas'] ?? '');
    $nueva_calle = trim($_POST['nueva_calle'] ?? '');
    $nueva_ciudad = trim($_POST['nueva_ciudad'] ?? '');

    // Si ingresó nueva dirección
    if (!$dir_id && !empty($nueva_calle) && !empty($nueva_ciudad)) {
        $stmt = $db->prepare("INSERT INTO direcciones (cliente_id, calle, ciudad, es_principal) VALUES (?,?,?,0)");
        $stmt->execute([$cliente['cliente_id'], $nueva_calle, $nueva_ciudad]);
        $dir_id = $db->lastInsertId();
    }

    if (!$dir_id || empty($metodo)) {
        $error = 'Selecciona una dirección y método de pago.';
    } else {
        $db->beginTransaction();
        try {
            // Validar stock disponible antes de confirmar la compra
            foreach ($itemsInfo as $vid => $item) {
                $stmt = $db->prepare("SELECT stock_actual FROM inventario WHERE variante_id = ? FOR UPDATE");
                $stmt->execute([$vid]);
                $stockActual = $stmt->fetchColumn();

                if ($stockActual === false || (int)$stockActual < (int)$item['cantidad']) {
                    throw new Exception('Stock insuficiente para ' . $item['nombre'] . '.');
                }
            }

            // Crear pedido
            $numPedido = 'PED-' . strtoupper(substr(uniqid(), -6)) . '-' . date('ymd');
            $stmt = $db->prepare("
                INSERT INTO pedidos (usuario_id, cupon_id, direccion_id, numero_pedido, subtotal, descuento, total, metodo_pago, notas)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$_SESSION['usuario_id'], $cuponId, $dir_id, $numPedido, $subtotal, $descuento, $total, $metodo, $notas]);
            $pedido_id = $db->lastInsertId();

            // Detalle + descontar stock
            foreach ($itemsInfo as $vid => $item) {
                $stmt = $db->prepare("INSERT INTO detalle_pedido (pedido_id, variante_id, cantidad, precio_unitario, subtotal) VALUES (?,?,?,?,?)");
                $stmt->execute([$pedido_id, $vid, $item['cantidad'], $item['precio'], $item['precio'] * $item['cantidad']]);

                $stmt = $db->prepare("UPDATE inventario SET stock_actual = stock_actual - ? WHERE variante_id = ?");
                $stmt->execute([$item['cantidad'], $vid]);
            }

            // Registrar pago
            $stmt = $db->prepare("INSERT INTO pagos (pedido_id, metodo, monto) VALUES (?,?,?)");
            $stmt->execute([$pedido_id, $metodo, $total]);

            // Actualizar usos del cupón
            if ($cuponId) {
                $db->prepare("UPDATE cupones SET usos_actuales = usos_actuales + 1 WHERE cupon_id = ?")->execute([$cuponId]);
            }

            $db->commit();

            // Limpiar sesión
            limpiarCarrito();
            unset($_SESSION['cupon_codigo'], $_SESSION['cupon_id']);

            header("Location: /ApexTech/cliente/confirmacion.php?pedido_id=$pedido_id");
            exit;
        } catch (Exception $e) {
            $db->rollBack();
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Checkout — APEX TECH';
include __DIR__ . '/../includes/header.php';
?>

<div class="container my-4" style="max-width:900px;">
    <h4 class="fw-bold mb-4"><i class="bi bi-lock text-primary me-2"></i>Finalizar Compra</h4>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="row g-4">

            <!-- ═══ DIRECCIÓN ════════════════════════════════════ -->
            <div class="col-md-7">
                <div class="bg-white rounded-3 p-4 shadow-sm mb-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-geo-alt text-primary me-1"></i>Dirección de Envío</h6>

                    <?php if (!empty($direcciones)): ?>
                        <?php foreach ($direcciones as $dir): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="direccion_id"
                                    value="<?= $dir['direccion_id'] ?>" id="dir<?= $dir['direccion_id'] ?>"
                                    <?= $dir['es_principal'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="dir<?= $dir['direccion_id'] ?>">
                                    <?= htmlspecialchars($dir['calle'] . ', ' . $dir['ciudad']) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                        <hr class="my-3">
                    <?php endif; ?>

                    <p class="text-muted small mb-2">Nueva dirección:</p>
                    <div class="row g-2">
                        <div class="col-8">
                            <input type="text" name="nueva_calle" class="form-control" placeholder="Calle y número">
                        </div>
                        <div class="col-4">
                            <input type="text" name="nueva_ciudad" class="form-control" placeholder="Ciudad">
                        </div>
                    </div>
                </div>

                <!-- Método de pago -->
                <div class="bg-white rounded-3 p-4 shadow-sm mb-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-credit-card text-primary me-1"></i>Método de Pago</h6>
                    <div class="row g-2">
                        <?php
                        $metodos = [
                            ['tarjeta',       'bi-credit-card',     'Tarjeta'],
                            ['transferencia', 'bi-bank',            'Transferencia'],
                            ['qr',            'bi-qr-code',         'QR'],
                            ['efectivo',      'bi-cash-coin',       'Efectivo'],
                        ];
                        foreach ($metodos as [$val, $icon, $label]):
                        ?>
                            <div class="col-6">
                                <input type="radio" class="btn-check" name="metodo_pago"
                                    id="m_<?= $val ?>" value="<?= $val ?>">
                                <label class="btn btn-outline-primary w-100 py-3" for="m_<?= $val ?>">
                                    <i class="bi <?= $icon ?> fs-4 d-block mb-1"></i>
                                    <?= $label ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Notas -->
                <div class="bg-white rounded-3 p-4 shadow-sm">
                    <h6 class="fw-bold mb-2"><i class="bi bi-chat-text text-primary me-1"></i>Notas del pedido</h6>
                    <textarea name="notas" class="form-control" rows="2"
                        placeholder="Instrucciones especiales de entrega..."></textarea>
                </div>
            </div>

            <!-- ═══ RESUMEN ══════════════════════════════════════ -->
            <div class="col-md-5">
                <div class="resumen-compra">
                    <h6 class="fw-bold mb-3">Resumen del pedido</h6>

                    <?php foreach ($itemsInfo as $item): ?>
                        <div class="d-flex justify-content-between mb-2 small">
                            <span class="text-muted">
                                <?= htmlspecialchars($item['nombre']) ?>
                                <br><small><?= htmlspecialchars($item['color'] ?? '') ?></small>
                                × <?= $item['cantidad'] ?>
                            </span>
                            <span>Bs. <?= number_format($item['precio'] * $item['cantidad'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>

                    <hr>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Subtotal</span>
                        <span>Bs. <?= number_format($subtotal, 2) ?></span>
                    </div>
                    <?php if ($descuento > 0): ?>
                        <div class="d-flex justify-content-between mb-1 text-success">
                            <span>Descuento <small>(<?= htmlspecialchars($cuponValido['codigo']) ?>)</small></span>
                            <span>−Bs. <?= number_format($descuento, 2) ?></span>
                        </div>
                        </p>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between mb-4">
                        <span class="fw-bold fs-5">Total</span>
                        <span class="fw-bold fs-5 text-primary">Bs. <?= number_format($total, 2) ?></span>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-medium">
                        <i class="bi bi-bag-check me-2"></i>Confirmar Pedido
                    </button>
                    <a href="/ApexTech/cliente/carrito.php" class="btn btn-outline-secondary w-100 mt-2 rounded-pill">
                        <i class="bi bi-arrow-left me-1"></i>Volver al carrito
                    </a>
                </div>
            </div>

        </div>
    </form>
</div>

<button id="btnScrollTop" class="btn btn-primary"><i class="bi bi-arrow-up"></i></button>
<?php include __DIR__ . '/../includes/footer.php'; ?>