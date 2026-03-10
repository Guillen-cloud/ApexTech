<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
requiereAdmin();
$db = getDB();

// Emitir factura — redirect antes de emitir cualquier HTML
if (isset($_GET['emitir'])) {
    $pedidoId = (int)$_GET['emitir'];
    $fac = $db->prepare("SELECT factura_id FROM facturas WHERE pedido_id=?");
    $fac->execute([$pedidoId]);
    if (!$fac->fetch()) {
        $last = $db->query("SELECT numero_factura FROM facturas ORDER BY factura_id DESC LIMIT 1")->fetch();
        $n = $last ? (int)substr($last['numero_factura'], -6) + 1 : 1;
        $numero = 'FAC-' . str_pad($n, 6, '0', STR_PAD_LEFT);
        $ped = $db->prepare("SELECT total FROM pedidos WHERE pedido_id=?");
        $ped->execute([$pedidoId]);
        $total = $ped->fetchColumn();
        $db->prepare("INSERT INTO facturas (pedido_id, numero_factura, monto_total, estado) VALUES (?,?,?,'emitida')")
            ->execute([$pedidoId, $numero, $total]);
    }
    header('Location: lista.php');
    exit;
}

$pageTitle    = 'Facturación — Admin APEX TECH';
$paginaActiva = 'facturacion';
require_once __DIR__ . '/../includes/admin_header.php';

$facturas = $db->query("
    SELECT f.*, pe.numero_pedido, CONCAT(u.nombre,' ',u.apellido) AS cliente
    FROM facturas f
    JOIN pedidos pe ON f.pedido_id = pe.pedido_id
    JOIN usuarios u ON pe.usuario_id = u.usuario_id
    ORDER BY f.factura_id DESC
")->fetchAll();

// Pedidos sin factura
$sinFactura = $db->query("
    SELECT pe.pedido_id, pe.numero_pedido, CONCAT(u.nombre,' ',u.apellido) AS cliente
    FROM pedidos pe
    LEFT JOIN facturas f ON pe.pedido_id = f.pedido_id
    JOIN usuarios u ON pe.usuario_id = u.usuario_id
    WHERE f.factura_id IS NULL AND pe.estado NOT IN ('cancelado')
    ORDER BY pe.fecha_pedido DESC
")->fetchAll();

$badges = ['emitida' => 'primary', 'pagada' => 'success', 'anulada' => 'danger'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-receipt text-primary me-2"></i>Facturas (<?= count($facturas) ?>)</h5>
    <span class="text-muted small"><?= count($sinFactura) ?> pedido(s) sin factura</span>
</div>

<?php if ($sinFactura): ?>
    <div class="alert alert-warning d-flex align-items-center rounded-3 mb-4">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <div>
            Pedidos pendientes de facturar:
            <?php foreach ($sinFactura as $p): ?>
                <a href="lista.php?emitir=<?= $p['pedido_id'] ?>" class="badge bg-warning text-dark text-decoration-none ms-1">
                    <?= htmlspecialchars($p['numero_pedido']) ?> <i class="bi bi-plus-circle"></i>
                </a>
            <?php endforeach ?>
        </div>
    </div>
<?php endif; ?>

<div class="bg-white rounded-3 shadow-sm overflow-hidden">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Nro. Factura</th>
                <th>Pedido</th>
                <th>Cliente</th>
                <th>Total</th>
                <th>Fecha</th>
                <th>Estado</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($facturas as $f): ?>
                <tr>
                    <td><code class="fw-bold text-primary fs-6"><?= htmlspecialchars($f['numero_factura']) ?></code></td>
                    <td>
                        <a href="../pedidos/ver.php?id=<?= $f['pedido_id'] ?>" class="text-decoration-none fw-medium">
                            <?= htmlspecialchars($f['numero_pedido']) ?>
                        </a>
                    </td>
                    <td><?= htmlspecialchars($f['cliente']) ?></td>
                    <td class="fw-bold text-success">Bs. <?= number_format($f['monto_total'], 2) ?></td>
                    <td class="small text-muted"><?= date('d/m/Y', strtotime($f['fecha_emision'])) ?></td>
                    <td><span class="badge bg-<?= $badges[$f['estado']] ?>"><?= ucfirst($f['estado']) ?></span></td>
                    <td>
                        <a href="imprimir.php?id=<?= $f['factura_id'] ?>" target="_blank"
                            class="btn btn-sm btn-outline-primary rounded-pill">
                            <i class="bi bi-printer"></i> Imprimir
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>