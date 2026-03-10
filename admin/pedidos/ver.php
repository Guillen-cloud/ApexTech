<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
requiereAdmin();
$db = getDB();

$id = (int)($_GET['id'] ?? 0);

// Actualizar estado — redirect antes de emitir cualquier HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nuevo_estado'])) {
    $db->prepare("UPDATE pedidos SET estado=? WHERE pedido_id=?")->execute([$_POST['nuevo_estado'], $id]);
    header("Location: ver.php?id=$id");
    exit;
}

$pageTitle    = 'Detalle de Pedido — Admin APEX TECH';
$paginaActiva = 'pedidos';
require_once __DIR__ . '/../includes/admin_header.php';

$pedQ = $db->prepare("
    SELECT pe.*, CONCAT(u.nombre,' ',u.apellido) AS cliente_nombre, u.email,
           c.telefono, c.tipo_cliente, c.nit,
           d.calle, d.ciudad, d.departamento, d.referencia
    FROM pedidos pe
    JOIN usuarios u ON pe.usuario_id = u.usuario_id
    LEFT JOIN clientes c ON u.usuario_id = c.usuario_id
    LEFT JOIN direcciones d ON pe.direccion_id = d.direccion_id
    WHERE pe.pedido_id=?
");
$pedQ->execute([$id]);
$ped = $pedQ->fetch();

if (!$ped) {
    echo '<div class="alert alert-danger">Pedido no encontrado</div>';
    include __DIR__ . '/../includes/admin_footer.php';
    exit;
}

$detalles = $db->prepare("
    SELECT dp.*, p.nombre AS producto, v.color, v.capacidad
    FROM detalle_pedido dp
    JOIN variantes v ON dp.variante_id = v.variante_id
    JOIN productos p ON v.producto_id = p.producto_id
    WHERE dp.pedido_id=?
");
$detalles->execute([$id]);
$items = $detalles->fetchAll();

$pago = $db->prepare("SELECT * FROM pagos WHERE pedido_id=? LIMIT 1");
$pago->execute([$id]);
$pago = $pago->fetch();

$envio = $db->prepare("SELECT * FROM envios WHERE pedido_id=? LIMIT 1");
$envio->execute([$id]);
$envio = $envio->fetch();

$factura = $db->prepare("SELECT * FROM facturas WHERE pedido_id=? LIMIT 1");
$factura->execute([$id]);
$factura = $factura->fetch();

$estados = ['pendiente', 'procesando', 'enviado', 'entregado', 'cancelado'];
$badgeEstado = ['pendiente' => 'warning', 'procesando' => 'info', 'enviado' => 'primary', 'entregado' => 'success', 'cancelado' => 'danger'];
?>

<div class="d-flex align-items-center mb-4 gap-3 flex-wrap">
    <a href="lista.php" class="btn btn-sm btn-outline-secondary rounded-pill">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
    <h5 class="fw-bold mb-0">Pedido <span class="text-primary"><?= htmlspecialchars($ped['numero_pedido']) ?></span></h5>
    <span class="badge bg-<?= $badgeEstado[$ped['estado']] ?> fs-6">
        <?= ucfirst($ped['estado']) ?>
    </span>
    <span class="ms-auto small text-muted"><?= date('d/m/Y H:i', strtotime($ped['fecha_pedido'])) ?></span>
</div>

<div class="row g-4 mb-4">
    <!-- Datos del cliente -->
    <div class="col-md-4">
        <div class="bg-white rounded-3 shadow-sm p-3 h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-person text-primary me-1"></i>Cliente</h6>
            <p class="mb-1 fw-medium"><?= htmlspecialchars($ped['cliente_nombre']) ?></p>
            <p class="mb-1 small text-muted"><?= htmlspecialchars($ped['email']) ?></p>
            <?php if ($ped['telefono']): ?><p class="mb-1 small"><?= htmlspecialchars($ped['telefono']) ?></p><?php endif ?>
            <?php if ($ped['nit']): ?><p class="mb-0 small">NIT/CI: <?= htmlspecialchars($ped['nit']) ?></p><?php endif ?>
        </div>
    </div>
    <!-- Dirección -->
    <div class="col-md-4">
        <div class="bg-white rounded-3 shadow-sm p-3 h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-geo-alt text-primary me-1"></i>Dirección de Entrega</h6>
            <p class="mb-1"><?= htmlspecialchars($ped['calle'] ?? '—') ?></p>
            <p class="mb-1"><?= htmlspecialchars(($ped['ciudad'] ?? '') . ', ' . ($ped['departamento'] ?? '')) ?></p>
            <?php if ($ped['referencia']): ?><p class="mb-0 small text-muted"><?= htmlspecialchars($ped['referencia']) ?></p><?php endif ?>
        </div>
    </div>
    <!-- Pago / Envío -->
    <div class="col-md-4">
        <div class="bg-white rounded-3 shadow-sm p-3 h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-credit-card text-primary me-1"></i>Pago & Envío</h6>
            <?php if ($pago): ?>
                <p class="mb-1">Método: <strong class="text-capitalize"><?= htmlspecialchars($pago['metodo']) ?></strong></p>
                <p class="mb-1">Estado pago:
                    <span class="badge bg-<?= ['pendiente' => 'warning', 'verificado' => 'success', 'rechazado' => 'danger'][$pago['estado']] ?>">
                        <?= ucfirst($pago['estado']) ?>
                    </span>
                </p>
            <?php endif ?>
            <?php if ($envio): ?>
                <p class="mb-1 mt-2">Envío: <span class="badge bg-info"><?= ucfirst(str_replace('_', ' ', $envio['estado'])) ?></span></p>
                <?php if ($envio['numero_tracking']): ?>
                    <p class="mb-0 small">Tracking: <code><?= htmlspecialchars($envio['numero_tracking']) ?></code></p>
                <?php endif ?>
            <?php else: ?>
                <p class="mb-0 text-muted small mt-2">Sin envío registrado aún</p>
            <?php endif ?>
        </div>
    </div>
</div>

<!-- Artículos -->
<div class="bg-white rounded-3 shadow-sm overflow-hidden mb-4">
    <div class="px-3 py-2 border-bottom">
        <h6 class="fw-bold mb-0">Artículos del Pedido</h6>
    </div>
    <table class="table table-hover mb-0 align-middle">
        <thead class="table-light">
            <tr>
                <th>Producto</th>
                <th>Variante</th>
                <th>P. Unit.</th>
                <th>Cantidad</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td class="fw-medium"><?= htmlspecialchars($it['producto']) ?></td>
                    <td class="small text-muted"><?= htmlspecialchars(implode(' / ', array_filter([$it['color'], $it['capacidad']]))) ?></td>
                    <td>Bs. <?= number_format($it['precio_unitario'], 2) ?></td>
                    <td><?= $it['cantidad'] ?></td>
                    <td class="fw-bold">Bs. <?= number_format($it['subtotal'], 2) ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
        <tfoot class="border-top">
            <?php if ($ped['descuento'] > 0): ?>
                <tr>
                    <td colspan="4" class="text-end text-muted">Descuento:</td>
                    <td class="fw-medium text-danger">-Bs. <?= number_format($ped['descuento'], 2) ?></td>
                </tr>
            <?php endif ?>
            <tr class="fw-bold fs-6">
                <td colspan="4" class="text-end">TOTAL:</td>
                <td class="text-success">Bs. <?= number_format($ped['total'], 2) ?></td>
            </tr>
        </tfoot>
    </table>
</div>

<!-- Acciones -->
<div class="bg-white rounded-3 shadow-sm p-3 d-flex flex-wrap gap-3 align-items-center">
    <form method="POST" class="d-flex align-items-center gap-2">
        <label class="fw-medium me-1">Cambiar estado:</label>
        <select name="nuevo_estado" class="form-select form-select-sm" style="width:auto">
            <?php foreach ($estados as $est): ?>
                <option value="<?= $est ?>" <?= $ped['estado'] === $est ? 'selected' : '' ?>><?= ucfirst($est) ?></option>
            <?php endforeach ?>
        </select>
        <button class="btn btn-sm btn-primary rounded-pill px-3">Guardar</button>
    </form>
    <?php if (!$factura): ?>
        <a href="../facturacion/lista.php?emitir=<?= $id ?>" class="btn btn-sm btn-success rounded-pill px-3">
            <i class="bi bi-receipt me-1"></i>Generar Factura
        </a>
    <?php else: ?>
        <a href="../facturacion/imprimir.php?id=<?= $factura['factura_id'] ?>" target="_blank"
            class="btn btn-sm btn-outline-success rounded-pill px-3">
            <i class="bi bi-printer me-1"></i>Ver Factura <?= htmlspecialchars($factura['numero_factura']) ?>
        </a>
    <?php endif ?>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>