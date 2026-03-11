<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';
requiereLogin();

$db      = getDB();
$carrito = obtenerCarrito();
$items   = [];
$subtotal = 0;

// Aplicar cupón
$cuponMsg   = '';
$cuponValido = null;
$descuento   = 0;
$codigoCupon = $_SESSION['cupon_codigo'] ?? '';

if (!empty($carrito)) {
    $ids = implode(',', array_map('intval', array_keys($carrito)));
    $stmt = $db->query("
        SELECT v.variante_id, v.sku, v.color, v.capacidad, v.precio_adicional,
               p.nombre, p.precio_base, p.imagen_url,
               i.stock_actual
        FROM variantes v
        JOIN productos p ON p.producto_id = v.producto_id
        LEFT JOIN inventario i ON i.variante_id = v.variante_id
        WHERE v.variante_id IN ($ids)
    ");
    foreach ($stmt->fetchAll() as $row) {
        $vid        = $row['variante_id'];
        $qty        = $carrito[$vid]['cantidad'];
        $precio     = $row['precio_base'] + $row['precio_adicional'];
        $sub        = $precio * $qty;
        $subtotal  += $sub;
        $label      = trim(implode(' / ', array_filter([$row['color'], $row['capacidad']])));
        $items[]    = array_merge($row, [
            'cantidad'  => $qty,
            'precio'    => $precio,
            'subtotal'  => $sub,
            'label'     => $label ?: 'Estándar',
        ]);
    }
}

// Procesar cupón
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aplicar_cupon'])) {
    $codigo = strtoupper(trim($_POST['cupon'] ?? ''));
    $stmt = $db->prepare("
        SELECT * FROM cupones
        WHERE codigo = ? AND activo = 1
          AND fecha_inicio <= CURDATE() AND fecha_fin >= CURDATE()
          AND (usos_maximos IS NULL OR usos_actuales < usos_maximos)
    ");
    $stmt->execute([$codigo]);
    $cupon = $stmt->fetch();
    if ($cupon) {
        $_SESSION['cupon_codigo'] = $codigo;
        $_SESSION['cupon_id']     = $cupon['cupon_id'];
        $cuponMsg = 'success';
    } else {
        unset($_SESSION['cupon_codigo'], $_SESSION['cupon_id']);
        $cuponMsg = 'error';
    }
    header('Location: /ApexTech/cliente/carrito.php');
    exit;
}

if (isset($_POST['quitar_cupon'])) {
    unset($_SESSION['cupon_codigo'], $_SESSION['cupon_id']);
    header('Location: /ApexTech/cliente/carrito.php');
    exit;
}

// Calcular descuento si hay cupón activo
if (!empty($codigoCupon) && !empty($carrito)) {
    $stmt = $db->prepare("SELECT * FROM cupones WHERE codigo = ? AND activo=1 AND fecha_fin >= CURDATE()");
    $stmt->execute([$codigoCupon]);
    $cuponValido = $stmt->fetch();
    if ($cuponValido) {
        $descuento = $cuponValido['tipo'] === 'porcentaje'
            ? round($subtotal * ($cuponValido['valor'] / 100), 2)
            : min($cuponValido['valor'], $subtotal);
    }
}

$total = $subtotal - $descuento;
$pageTitle = 'Mi Carrito — APEX TECH';
include __DIR__ . '/../includes/header.php';
?>

<div class="container my-4">
    <h4 class="fw-bold mb-4"><i class="bi bi-cart3 text-primary me-2"></i>Mi Carrito</h4>

    <?php if (isset($_GET['cupon'])): ?>
        <div class="alert alert-<?= $_GET['cupon'] === 'ok' ? 'success' : 'danger' ?> alert-dismissible fade show">
            <?= $_GET['cupon'] === 'ok' ? '<i class="bi bi-check-circle me-2"></i>Cupón aplicado correctamente' : '<i class="bi bi-x-circle me-2"></i>Cupón inválido o expirado' ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <div class="text-center py-5">
            <i class="bi bi-cart-x display-1 text-muted"></i>
            <h5 class="mt-3 text-muted">Tu carrito está vacío</h5>
            <a href="/ApexTech/index.php" class="btn btn-primary mt-3 rounded-pill px-4">
                <i class="bi bi-shop me-1"></i> Ir a la tienda
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">

            <!-- ═══ ITEMS ════════════════════════════════════ -->
            <div class="col-lg-8">
                <?php foreach ($items as $item): ?>
                    <div class="carrito-item d-flex align-items-center gap-3" id="row-<?= $item['variante_id'] ?>">
                        <!-- Imagen -->
                        <div class="flex-shrink-0">
                            <?php if (!empty($item['imagen_url'])): ?>
                                <img src="<?= htmlspecialchars('/ApexTech/' . ltrim($item['imagen_url'], '/')) ?>"
                                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                    style="width:70px;height:70px;object-fit:contain;" alt="<?= htmlspecialchars($item['nombre']) ?>">
                                <div style="width:70px;height:70px;display:none;" class="bg-light rounded align-items-center justify-content-center">
                                    <i class="bi bi-box-seam fs-3 text-muted"></i>
                                </div>
                            <?php else: ?>
                                <div style="width:70px;height:70px;" class="bg-light rounded d-flex align-items-center justify-content-center">
                                    <i class="bi bi-box-seam fs-3 text-muted"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <!-- Info -->
                        <div class="flex-grow-1">
                            <h6 class="mb-0 fw-semibold"><?= htmlspecialchars($item['nombre']) ?></h6>
                            <small class="text-muted"><?= htmlspecialchars($item['label']) ?></small>
                            <div class="text-primary fw-bold mt-1">Bs. <?= number_format($item['precio'], 2) ?></div>
                        </div>
                        <!-- Cantidad -->
                        <div class="d-flex align-items-center border rounded-pill overflow-hidden">
                            <button class="btn btn-light px-2 py-1"
                                onclick="cambiarCantidad(<?= $item['variante_id'] ?>, -1)">−</button>
                            <span class="px-3 fw-bold" id="qty-<?= $item['variante_id'] ?>"><?= $item['cantidad'] ?></span>
                            <button class="btn btn-light px-2 py-1"
                                onclick="cambiarCantidad(<?= $item['variante_id'] ?>, 1, <?= $item['stock_actual'] ?>)">+</button>
                        </div>
                        <!-- Subtotal -->
                        <div class="text-end" style="min-width:90px;">
                            <div class="fw-bold" id="sub-<?= $item['variante_id'] ?>">
                                Bs. <?= number_format($item['subtotal'], 2) ?>
                            </div>
                            <button class="btn btn-link text-danger p-0 mt-1 small"
                                onclick="eliminarItem(<?= $item['variante_id'] ?>)">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Cupón -->
                <div class="bg-white rounded-3 p-3 mt-3 shadow-sm">
                    <p class="fw-medium mb-2"><i class="bi bi-tag text-primary me-1"></i> ¿Tienes un cupón?</p>
                    <?php if ($cuponValido): ?>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-success fs-6 px-3 py-2">
                                <?= htmlspecialchars($cuponValido['codigo']) ?>
                                — <?= $cuponValido['tipo'] === 'porcentaje' ? $cuponValido['valor'] . '%' : 'Bs. ' . number_format($cuponValido['valor'], 2) ?> OFF
                            </span>
                            <form method="POST">
                                <button class="btn btn-sm btn-outline-danger rounded-pill" name="quitar_cupon">
                                    <i class="bi bi-x"></i> Quitar
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <form method="POST" class="d-flex gap-2">
                            <input type="text" name="cupon" class="form-control" placeholder="Código de cupón" style="max-width:200px;">
                            <button class="btn btn-outline-primary rounded-pill px-3" name="aplicar_cupon">Aplicar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ═══ RESUMEN ══════════════════════════════════ -->
            <div class="col-lg-4">
                <div class="resumen-compra">
                    <h6 class="fw-bold mb-3"><i class="bi bi-receipt text-primary me-1"></i> Resumen</h6>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span>Bs. <?= number_format($subtotal, 2) ?></span>
                    </div>
                    <?php if ($descuento > 0): ?>
                        <div class="d-flex justify-content-between mb-2 text-success">
                            <span><i class="bi bi-tag-fill me-1"></i>Descuento</span>
                            <span>−Bs. <?= number_format($descuento, 2) ?></span>
                        </div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between mb-4">
                        <span class="fw-bold fs-5">Total</span>
                        <span class="fw-bold fs-5 text-primary">Bs. <?= number_format($total, 2) ?></span>
                    </div>
                    <a href="/ApexTech/cliente/checkout.php"
                        class="btn btn-primary w-100 py-2 rounded-pill fw-medium">
                        <i class="bi bi-lock me-2"></i>Proceder al pago
                    </a>
                    <a href="/ApexTech/index.php" class="btn btn-outline-secondary w-100 mt-2 rounded-pill">
                        <i class="bi bi-arrow-left me-1"></i>Seguir comprando
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<button id="btnScrollTop" class="btn btn-primary"><i class="bi bi-arrow-up"></i></button>

<script>
    function cambiarCantidad(vid, delta, maxStock = 99) {
        const span = document.getElementById('qty-' + vid);
        let qty = parseInt(span.textContent) + delta;
        if (qty < 1) {
            eliminarItem(vid);
            return;
        }
        if (qty > maxStock) {
            mostrarToast('Stock máximo: ' + maxStock, 'warning');
            return;
        }
        fetch('/ApexTech/cliente/ajax_carrito.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'accion=actualizar&variante_id=' + vid + '&cantidad=' + qty
        }).then(r => r.json()).then(() => location.reload());
    }

    function eliminarItem(vid) {
        fetch('/ApexTech/cliente/ajax_carrito.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'accion=eliminar&variante_id=' + vid
        }).then(r => r.json()).then(() => location.reload());
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>