<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';
requiereLogin();

$db        = getDB();
$pedido_id = (int)($_GET['pedido_id'] ?? 0);

$stmt = $db->prepare("
    SELECT p.*, d.calle, d.ciudad,
           u.nombre, u.email
    FROM pedidos p
    JOIN usuarios u ON u.usuario_id = p.usuario_id
    JOIN direcciones d ON d.direccion_id = p.direccion_id
    WHERE p.pedido_id = ? AND p.usuario_id = ?
");
$stmt->execute([$pedido_id, $_SESSION['usuario_id']]);
$pedido = $stmt->fetch();

if (!$pedido) {
    header('Location: /ApexTech/index.php');
    exit;
}

$stmt = $db->prepare("
    SELECT dp.*, v.color, v.capacidad, p.nombre, p.imagen_url
    FROM detalle_pedido dp
    JOIN variantes v ON v.variante_id = dp.variante_id
    JOIN productos p ON p.producto_id = v.producto_id
    WHERE dp.pedido_id = ?
");
$stmt->execute([$pedido_id]);
$detalles = $stmt->fetchAll();

$pageTitle = 'Pedido Confirmado — APEX TECH';
include __DIR__ . '/../includes/header.php';
?>

<div class="container my-5" style="max-width:700px;">
    <!-- Éxito -->
    <div class="text-center mb-5">
        <div class="display-1 text-success mb-3"><i class="bi bi-check-circle-fill"></i></div>
        <h3 class="fw-bold">¡Pedido Confirmado!</h3>
        <p class="text-muted">Gracias por tu compra, <?= htmlspecialchars($pedido['nombre']) ?>.</p>
        <span class="badge bg-primary fs-6 px-3 py-2">Pedido #<?= str_pad($pedido_id, 5, '0', STR_PAD_LEFT) ?></span>
    </div>

    <!-- Detalle del pedido -->
    <div class="bg-white rounded-3 shadow-sm p-4 mb-4">
        <h6 class="fw-bold mb-3"><i class="bi bi-bag text-primary me-1"></i> Detalle del Pedido</h6>
        <?php foreach ($detalles as $d): ?>
            <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                <div style="width:60px;height:60px;" class="bg-light rounded d-flex align-items-center justify-content-center flex-shrink-0">
                    <?php if (!empty($d['imagen_url'])): ?>
                        <img src="<?= htmlspecialchars('/ApexTech/' . ltrim($d['imagen_url'], '/')) ?>"
                            onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                            style="max-width:55px;max-height:55px;object-fit:contain;" alt="<?= htmlspecialchars($d['nombre']) ?>">
                        <div style="width:55px;height:55px;display:none;" class="bg-light rounded align-items-center justify-content-center">
                            <i class="bi bi-box-seam text-muted"></i>
                        </div>
                    <?php else: ?>
                        <i class="bi bi-box-seam text-muted fs-4"></i>
                    <?php endif; ?>
                </div>
                <div class="flex-grow-1">
                    <p class="mb-0 fw-medium"><?= htmlspecialchars($d['nombre']) ?></p>
                    <small class="text-muted"><?= htmlspecialchars($d['color'] ?? '') ?> — Cant: <?= $d['cantidad'] ?></small>
                </div>
                <div class="fw-bold text-primary">Bs. <?= number_format($d['subtotal'], 2) ?></div>
            </div>
        <?php endforeach; ?>

        <div class="d-flex justify-content-between mt-2"><span class="text-muted">Subtotal</span><span>Bs. <?= number_format($pedido['subtotal'], 2) ?></span></div>
        <?php if ($pedido['descuento'] > 0): ?>
            <div class="d-flex justify-content-between text-success"><span>Descuento</span><span>−Bs. <?= number_format($pedido['descuento'], 2) ?></span></div>
        <?php endif; ?>
        <div class="d-flex justify-content-between fw-bold fs-5 mt-2 pt-2 border-top">
            <span>Total</span><span class="text-primary">Bs. <?= number_format($pedido['total'], 2) ?></span>
        </div>
    </div>

    <!-- Dirección y estado -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="bg-white rounded-3 shadow-sm p-3">
                <p class="small fw-bold text-muted text-uppercase mb-1">Envío a</p>
                <p class="mb-0"><?= htmlspecialchars($pedido['calle'] . ', ' . $pedido['ciudad']) ?></p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="bg-white rounded-3 shadow-sm p-3">
                <p class="small fw-bold text-muted text-uppercase mb-1">Estado</p>
                <span class="badge bg-warning text-dark fs-6">
                    <i class="bi bi-clock me-1"></i>Pendiente
                </span>
            </div>
        </div>
    </div>

    <!-- Acciones -->
    <div class="d-flex gap-2 justify-content-center">
        <a href="/ApexTech/cliente/mis-pedidos.php" class="btn btn-primary rounded-pill px-4">
            <i class="bi bi-bag me-1"></i>Ver mis pedidos
        </a>
        <a href="/ApexTech/index.php" class="btn btn-outline-secondary rounded-pill px-4">
            <i class="bi bi-shop me-1"></i>Seguir comprando
        </a>
    </div>
</div>

<button id="btnScrollTop" class="btn btn-primary"><i class="bi bi-arrow-up"></i></button>
<?php include __DIR__ . '/../includes/footer.php'; ?>