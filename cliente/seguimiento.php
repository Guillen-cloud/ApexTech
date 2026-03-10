<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
requiereLogin();
$db  = getDB();
$uid = $_SESSION['usuario_id'];
$id  = (int)($_GET['id'] ?? 0);

$pedQ = $db->prepare("
    SELECT pe.*, CONCAT(u.nombre,' ',u.apellido) AS cliente_nombre
    FROM pedidos pe
    JOIN usuarios u ON pe.usuario_id = u.usuario_id
    WHERE pe.pedido_id=? AND pe.usuario_id=?
");
$pedQ->execute([$id, $uid]);
$ped = $pedQ->fetch();

if (!$ped) {
    header('Location: mis-pedidos.php');
    exit;
}

$envio = $db->prepare("SELECT * FROM envios WHERE pedido_id=? LIMIT 1");
$envio->execute([$id]);
$envio = $envio->fetch();

$detalles = $db->prepare("
    SELECT dp.*, p.nombre AS producto, p.imagen_url, v.color, v.capacidad
    FROM detalle_pedido dp
    JOIN variantes v ON dp.variante_id = v.variante_id
    JOIN productos p ON v.producto_id = p.producto_id
    WHERE dp.pedido_id=?
");
$detalles->execute([$id]);
$items = $detalles->fetchAll();

// Pasos del timeline
$pasos = [
    ['key' => 'pendiente',  'label' => 'Pedido Recibido',     'icon' => 'bag-check'],
    ['key' => 'procesando', 'label' => 'En Procesamiento',    'icon' => 'gear'],
    ['key' => 'enviado',    'label' => 'En Camino',            'icon' => 'truck'],
    ['key' => 'entregado',  'label' => 'Entregado',            'icon' => 'house-check'],
];
$ordenEstados = ['pendiente' => 0, 'procesando' => 1, 'enviado' => 2, 'entregado' => 3, 'cancelado' => -1];
$estadoActual = $ordenEstados[$ped['estado']] ?? 0;

$pageTitle = 'Seguimiento de Pedido — APEX TECH';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5" style="max-width:720px">
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="mis-pedidos.php" class="btn btn-sm btn-outline-secondary rounded-pill">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0">Seguimiento</h4>
            <small class="text-muted"><?= htmlspecialchars($ped['numero_pedido']) ?></small>
        </div>
    </div>

    <?php if ($ped['estado'] === 'cancelado'): ?>
        <div class="alert alert-danger d-flex align-items-center rounded-3">
            <i class="bi bi-x-octagon-fill me-2 fs-4"></i>
            <div><strong>Pedido Cancelado.</strong> Para más información contáctanos.</div>
        </div>
    <?php else: ?>
        <!-- Timeline -->
        <div class="bg-white rounded-3 shadow-sm p-4 mb-4">
            <div class="d-flex justify-content-between position-relative">
                <!-- línea conectora -->
                <div class="position-absolute bg-light" style="height:3px;top:22px;left:10%;right:10%;z-index:0"></div>
                <?php foreach ($pasos as $i => $paso):
                    $done    = $i <= $estadoActual;
                    $current = $i === $estadoActual;
                ?>
                    <div class="text-center position-relative z-1" style="width:23%">
                        <div class="mx-auto rounded-circle d-flex align-items-center justify-content-center mb-2 <?= $done ? 'bg-primary text-white' : 'bg-light text-muted' ?>"
                            style="width:46px;height:46px;border:3px solid <?= $done ? '#0d6efd' : '#dee2e6' ?>;font-size:1.2rem">
                            <i class="bi bi-<?= $paso['icon'] ?>"></i>
                        </div>
                        <small class="fw-<?= $current ? 'bold text-primary' : ($done ? 'medium' : 'normal text-muted') ?>"
                            style="font-size:0.75rem">
                            <?= $paso['label'] ?>
                        </small>
                        <?php if ($current): ?>
                            <div><span class="badge bg-primary mt-1" style="font-size:0.65rem">Actual</span></div>
                        <?php endif ?>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    <?php endif ?>

    <!-- Info de envío -->
    <?php if ($envio): ?>
        <div class="bg-white rounded-3 shadow-sm p-4 mb-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-truck text-primary me-2"></i>Datos de Envío</h5>
            <div class="row g-3 text-sm">
                <div class="col-6">
                    <span class="text-muted">Empresa</span>
                    <p class="fw-medium mb-0"><?= htmlspecialchars($envio['empresa_envio'] ?? '—') ?></p>
                </div>
                <div class="col-6">
                    <span class="text-muted">Nro. Tracking</span>
                    <p class="fw-medium mb-0"><code><?= htmlspecialchars($envio['numero_tracking'] ?? '—') ?></code></p>
                </div>
                <div class="col-6">
                    <span class="text-muted">Fecha de envío</span>
                    <p class="fw-medium mb-0"><?= $envio['fecha_envio'] ? date('d/m/Y', strtotime($envio['fecha_envio'])) : '—' ?></p>
                </div>
                <div class="col-6">
                    <span class="text-muted">Entrega estimada</span>
                    <p class="fw-medium mb-0"><?= $envio['fecha_entrega_estimada'] ? date('d/m/Y', strtotime($envio['fecha_entrega_estimada'])) : '—' ?></p>
                </div>
            </div>
        </div>
    <?php endif ?>

    <!-- Productos del pedido -->
    <div class="bg-white rounded-3 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-bottom">
            <h5 class="fw-bold mb-0">Artículos</h5>
        </div>
        <?php foreach ($items as $it): ?>
            <div class="d-flex align-items-center gap-3 px-4 py-3 border-bottom">
                <?php if ($it['imagen_url']): ?>
                    <img src="<?= htmlspecialchars('/ApexTech/' . $it['imagen_url']) ?>"
                        alt="" width="56" height="56" class="rounded-3 object-fit-contain border">
                <?php else: ?>
                    <div class="bg-light rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:56px;height:56px">
                        <i class="bi bi-box text-secondary fs-4"></i>
                    </div>
                <?php endif ?>
                <div class="flex-grow-1">
                    <p class="fw-medium mb-0"><?= htmlspecialchars($it['producto']) ?></p>
                    <small class="text-muted"><?= htmlspecialchars(implode(' / ', array_filter([$it['color'], $it['capacidad']]))) ?></small>
                </div>
                <div class="text-end">
                    <div class="fw-bold">Bs. <?= number_format($it['subtotal'], 2) ?></div>
                    <small class="text-muted">×<?= $it['cantidad'] ?></small>
                </div>
            </div>
        <?php endforeach ?>
        <div class="px-4 py-3 d-flex justify-content-between fw-bold fs-5 border-top">
            <span>Total</span>
            <span class="text-success">Bs. <?= number_format($ped['total'], 2) ?></span>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>