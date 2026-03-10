<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
requiereLogin();
$db  = getDB();
$uid = $_SESSION['usuario_id'];

$pedidos = $db->prepare("
    SELECT pe.*, COUNT(dp.detalle_id) AS total_items,
           f.factura_id, f.numero_factura
    FROM pedidos pe
    LEFT JOIN detalle_pedido dp ON pe.pedido_id = dp.pedido_id
    LEFT JOIN facturas f ON f.pedido_id = pe.pedido_id
    WHERE pe.usuario_id=?
    GROUP BY pe.pedido_id
    ORDER BY pe.fecha_pedido DESC
");
$pedidos->execute([$uid]);
$pedidos = $pedidos->fetchAll();

$badges = [
    'pendiente'  => 'warning',
    'procesando' => 'info',
    'enviado'    => 'primary',
    'entregado'  => 'success',
    'cancelado'  => 'danger',
];

$pageTitle = 'Mis Pedidos — APEX TECH';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="mi-cuenta.php" class="btn btn-sm btn-outline-secondary rounded-pill">
            <i class="bi bi-arrow-left"></i>
        </a>
        <h3 class="fw-bold mb-0"><i class="bi bi-bag-check text-primary me-2"></i>Mis Pedidos</h3>
    </div>

    <?php if (!$pedidos): ?>
        <div class="text-center py-5">
            <i class="bi bi-bag text-muted" style="font-size:4rem"></i>
            <p class="text-muted mt-3">Aún no has realizado ningún pedido.</p>
            <a href="../index.php" class="btn btn-primary rounded-pill px-4">Ver Catálogo</a>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($pedidos as $ped): ?>
                <div class="col-12">
                    <div class="bg-white rounded-3 shadow-sm p-3 d-flex flex-wrap gap-3 align-items-center">
                        <div>
                            <div class="fw-bold text-primary fs-6"><?= htmlspecialchars($ped['numero_pedido']) ?></div>
                            <div class="small text-muted"><?= date('d/m/Y H:i', strtotime($ped['fecha_pedido'])) ?></div>
                        </div>
                        <div class="text-center">
                            <div class="fw-medium"><?= $ped['total_items'] ?> producto(s)</div>
                            <div class="small text-muted">artículos</div>
                        </div>
                        <div class="text-center">
                            <div class="fw-bold text-success fs-5">Bs. <?= number_format($ped['total'], 2) ?></div>
                            <div class="small text-muted text-capitalize"><?= htmlspecialchars($ped['metodo_pago'] ?? '') ?></div>
                        </div>
                        <div>
                            <span class="badge bg-<?= $badges[$ped['estado']] ?? 'secondary' ?> fs-6">
                                <?= ucfirst($ped['estado']) ?>
                            </span>
                        </div>
                        <div class="ms-auto d-flex gap-2 flex-wrap">
                            <a href="seguimiento.php?id=<?= $ped['pedido_id'] ?>"
                                class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                <i class="bi bi-geo-alt me-1"></i>Seguimiento
                            </a>
                            <?php if ($ped['factura_id']): ?>
                                <a href="../admin/facturacion/imprimir.php?id=<?= $ped['factura_id'] ?>"
                                    target="_blank"
                                    class="btn btn-sm btn-outline-success rounded-pill px-3">
                                    <i class="bi bi-file-earmark-pdf me-1"></i>Factura
                                </a>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>