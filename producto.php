<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/session.php';

$db         = getDB();
$producto_id = (int)($_GET['id'] ?? 0);

if (!$producto_id) {
    header('Location: /ApexTech/index.php');
    exit;
}

$stmt = $db->prepare("
    SELECT p.*, c.nombre AS categoria_nombre, m.nombre AS marca_nombre
    FROM productos p
    JOIN categorias c ON p.categoria_id = c.categoria_id
    JOIN marcas m ON p.marca_id = m.marca_id
    WHERE p.producto_id = ? AND p.activo = 1
");
$stmt->execute([$producto_id]);
$producto = $stmt->fetch();

if (!$producto) {
    header('Location: /ApexTech/index.php');
    exit;
}

// Variantes con stock
$stmt = $db->prepare("
    SELECT v.*, i.stock_actual
    FROM variantes v
    LEFT JOIN inventario i ON i.variante_id = v.variante_id
    WHERE v.producto_id = ? AND v.activo = 1
    ORDER BY v.variante_id
");
$stmt->execute([$producto_id]);
$variantes = $stmt->fetchAll();

// Productos relacionados
$stmt = $db->prepare("
    SELECT p.*, m.nombre AS marca_nombre,
           MIN(v.variante_id) AS variante_id,
           SUM(i.stock_actual) AS stock_total
    FROM productos p
    JOIN marcas m ON p.marca_id = m.marca_id
    LEFT JOIN variantes v ON v.producto_id = p.producto_id AND v.activo = 1
    LEFT JOIN inventario i ON i.variante_id = v.variante_id
    WHERE p.categoria_id = ? AND p.producto_id != ? AND p.activo = 1
    GROUP BY p.producto_id
    LIMIT 4
");
$stmt->execute([$producto['categoria_id'], $producto_id]);
$relacionados = $stmt->fetchAll();

$pageTitle = htmlspecialchars($producto['nombre']) . ' — APEX TECH';
include __DIR__ . '/includes/header.php';
?>

<div class="container my-4">
    <!-- Miga de pan -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/ApexTech/index.php">Inicio</a></li>
            <li class="breadcrumb-item">
                <a href="/ApexTech/index.php?categoria=<?= $producto['categoria_id'] ?>">
                    <?= htmlspecialchars($producto['categoria_nombre']) ?>
                </a>
            </li>
            <li class="breadcrumb-item active"><?= htmlspecialchars($producto['nombre']) ?></li>
        </ol>
    </nav>

    <div class="row g-5">

        <!-- ═══ IMAGEN ════════════════════════════════════════ -->
        <div class="col-md-5">
            <div class="bg-white rounded-3 p-4 shadow-sm text-center">
                <?php if (!empty($producto['imagen_url'])): ?>
                    <img src="<?= htmlspecialchars($producto['imagen_url']) ?>"
                        class="img-fluid" alt="<?= htmlspecialchars($producto['nombre']) ?>"
                        style="max-height:350px;object-fit:contain;">
                <?php else: ?>
                    <i class="bi bi-box-seam" style="font-size:8rem;color:#ccc;"></i>
                <?php endif; ?>
            </div>
        </div>

        <!-- ═══ INFO PRODUCTO ═════════════════════════════════ -->
        <div class="col-md-7">
            <span class="badge bg-primary mb-2"><?= htmlspecialchars($producto['categoria_nombre']) ?></span>
            <h2 class="fw-bold mb-1"><?= htmlspecialchars($producto['nombre']) ?></h2>
            <p class="text-muted mb-3">Marca: <strong><?= htmlspecialchars($producto['marca_nombre']) ?></strong></p>

            <?php if (!empty($producto['descripcion'])): ?>
                <p class="text-secondary mb-4"><?= nl2br(htmlspecialchars($producto['descripcion'])) ?></p>
            <?php endif; ?>

            <!-- Precio -->
            <div class="precio mb-4" id="precioActual">
                $<?= number_format($producto['precio_base'], 2) ?> <span class="text-muted fs-6">USD</span>
            </div>

            <!-- Variantes -->
            <?php if (!empty($variantes)): ?>
                <div class="mb-4">
                    <p class="fw-medium mb-2">Selecciona una variante:</p>
                    <div class="row g-2" id="variantesContainer">
                        <?php foreach ($variantes as $v): ?>
                            <?php
                            $stock = (int)$v['stock_actual'];
                            $label = trim(implode(' / ', array_filter([$v['color'], $v['capacidad'], $v['modelo']])));
                            $disabled = $stock === 0;
                            $precioTotal = $producto['precio_base'] + $v['precio_adicional'];
                            ?>
                            <div class="col-auto">
                                <input type="radio" class="btn-check variante-radio" name="variante"
                                    id="v<?= $v['variante_id'] ?>"
                                    value="<?= $v['variante_id'] ?>"
                                    data-precio="<?= $precioTotal ?>"
                                    data-stock="<?= $stock ?>"
                                    <?= $disabled ? 'disabled' : '' ?>
                                    <?= !$disabled && $v === $variantes[0] ? 'checked' : '' ?>>
                                <label class="btn btn-outline-primary btn-sm" for="v<?= $v['variante_id'] ?>">
                                    <?= htmlspecialchars($label ?: 'Estándar') ?>
                                    <?php if ($stock === 0): ?>
                                        <span class="text-danger small"> (sin stock)</span>
                                    <?php elseif ($stock <= 5): ?>
                                        <span class="text-warning small"> (últimas <?= $stock ?>)</span>
                                    <?php endif; ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Cantidad -->
                <div class="d-flex align-items-center gap-3 mb-4">
                    <label class="fw-medium">Cantidad:</label>
                    <div class="d-flex align-items-center border rounded-pill overflow-hidden">
                        <button class="btn btn-light px-3" id="btnMenos" type="button">−</button>
                        <input type="number" id="cantidad" value="1" min="1"
                            class="form-control border-0 text-center" style="width:60px;">
                        <button class="btn btn-light px-3" id="btnMas" type="button">+</button>
                    </div>
                    <small class="text-muted" id="stockDisp"></small>
                </div>

                <!-- Botón agregar -->
                <div class="d-flex gap-2">
                    <button class="btn btn-primary btn-lg rounded-pill px-4 btn-carrito"
                        id="btnAgregar" onclick="agregarDesdeDetalle()">
                        <i class="bi bi-cart-plus me-2"></i>Agregar al carrito
                    </button>
                    <a href="/ApexTech/index.php" class="btn btn-outline-secondary btn-lg rounded-pill px-4">
                        <i class="bi bi-arrow-left"></i> Volver
                    </a>
                </div>
            <?php else: ?>
                <div class="alert alert-warning">Este producto no tiene variantes disponibles.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ═══ PRODUCTOS RELACIONADOS ════════════════════════ -->
    <?php if (!empty($relacionados)): ?>
        <div class="mt-5">
            <h5 class="fw-bold mb-4">Productos Relacionados</h5>
            <div class="row g-3">
                <?php foreach ($relacionados as $r): ?>
                    <div class="col-6 col-md-3">
                        <div class="card product-card h-100 shadow-sm">
                            <a href="/ApexTech/producto.php?id=<?= $r['producto_id'] ?>">
                                <div class="card-img-top d-flex align-items-center justify-content-center bg-light" style="height:140px;">
                                    <?php if (!empty($r['imagen_url'])): ?>
                                        <img src="<?= htmlspecialchars($r['imagen_url']) ?>" class="img-fluid" style="max-height:130px;object-fit:contain;">
                                    <?php else: ?>
                                        <i class="bi bi-box-seam display-4 text-muted"></i>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <div class="card-body p-2">
                                <p class="small fw-medium mb-1">
                                    <a href="/ApexTech/producto.php?id=<?= $r['producto_id'] ?>" class="text-dark text-decoration-none">
                                        <?= htmlspecialchars($r['nombre']) ?>
                                    </a>
                                </p>
                                <div class="precio" style="font-size:1rem;">$<?= number_format($r['precio_base'], 2) ?></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<button id="btnScrollTop" class="btn btn-primary">
    <i class="bi bi-arrow-up"></i>
</button>

<script>
    // Actualizar precio y stock según variante seleccionada
    function actualizarVariante() {
        const sel = document.querySelector('.variante-radio:checked');
        if (!sel) return;
        const precio = parseFloat(sel.dataset.precio);
        const stock = parseInt(sel.dataset.stock);
        document.getElementById('precioActual').innerHTML =
            '$' + precio.toFixed(2) + ' <span class="text-muted fs-6">USD</span>';
        document.getElementById('stockDisp').textContent =
            stock > 0 ? 'Stock: ' + stock + ' unidades' : 'Sin stock';
        const qty = document.getElementById('cantidad');
        qty.max = stock;
        if (parseInt(qty.value) > stock) qty.value = stock;
        document.getElementById('btnAgregar').disabled = stock === 0;
    }

    document.querySelectorAll('.variante-radio').forEach(r =>
        r.addEventListener('change', actualizarVariante));
    actualizarVariante();

    document.getElementById('btnMenos').addEventListener('click', function() {
        const q = document.getElementById('cantidad');
        if (parseInt(q.value) > 1) q.value = parseInt(q.value) - 1;
    });
    document.getElementById('btnMas').addEventListener('click', function() {
        const q = document.getElementById('cantidad');
        const max = parseInt(q.max) || 99;
        if (parseInt(q.value) < max) q.value = parseInt(q.value) + 1;
    });

    function agregarDesdeDetalle() {
        const sel = document.querySelector('.variante-radio:checked');
        if (!sel) {
            mostrarToast('Selecciona una variante', 'warning');
            return;
        }
        const cantidad = parseInt(document.getElementById('cantidad').value) || 1;
        fetch('/ApexTech/cliente/ajax_carrito.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: 'accion=agregar&variante_id=' + sel.value + '&cantidad=' + cantidad
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'ok') {
                    mostrarToast('¡Producto agregado al carrito! ✓', 'success');
                    const badge = document.querySelector('.navbar .badge');
                    if (badge) badge.textContent = data.total;
                } else if (data.status === 'login') {
                    window.location.href = '/ApexTech/auth/login.php';
                } else {
                    mostrarToast(data.mensaje || 'Error', 'danger');
                }
            });
    }
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>