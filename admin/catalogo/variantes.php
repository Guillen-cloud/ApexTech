<?php
$pageTitle    = 'Variantes — Admin APEX TECH';
$paginaActiva = 'productos';
require_once __DIR__ . '/../includes/admin_header.php';
$db = getDB();

$productoId = (int)($_GET['producto_id'] ?? 0);
if (!$productoId) {
    header('Location: productos.php');
    exit;
}

$producto = $db->prepare("SELECT * FROM productos WHERE producto_id=?");
$producto->execute([$productoId]);
$producto = $producto->fetch();
if (!$producto) {
    header('Location: productos.php');
    exit;
}

$msg = '';
if (isset($_GET['err']) && $_GET['err'] === 'sku') {
    $msg = "<div class='alert alert-danger alert-dismissible fade show'>El SKU ya existe. Usa un SKU unico.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
}

// Crear variante
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear'])) {
    $sku = trim($_POST['sku'] ?? '');
    $skuExiste = $db->prepare("SELECT 1 FROM variantes WHERE sku = ? LIMIT 1");
    $skuExiste->execute([$sku]);

    if ($skuExiste->fetchColumn()) {
        header("Location: variantes.php?producto_id=$productoId&err=sku");
        exit;
    }

    try {
        $db->beginTransaction();
        $db->prepare("INSERT INTO variantes (producto_id, sku, color, capacidad, precio_adicional) VALUES (?,?,?,?,?)")
            ->execute([
                $productoId,
                $sku,
                trim($_POST['color'] ?? ''),
                trim($_POST['capacidad'] ?? ''),
                (float)($_POST['precio_adicional'] ?? 0),
            ]);

        $varianteId = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO inventario (variante_id, stock_actual, stock_minimo) VALUES (?, 0, 5)")
            ->execute([$varianteId]);

        $db->commit();
        header("Location: variantes.php?producto_id=$productoId");
        exit;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        header("Location: variantes.php?producto_id=$productoId&err=sku");
        exit;
    }
}

// Eliminar variante
if (isset($_GET['del'])) {
    $db->prepare("DELETE FROM variantes WHERE variante_id=? AND producto_id=?")->execute([(int)$_GET['del'], $productoId]);
    header("Location: variantes.php?producto_id=$productoId");
    exit;
}

// Actualizar stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upd_stock'])) {
    $db->prepare("UPDATE inventario SET stock_actual=? WHERE variante_id=?")
        ->execute([(int)$_POST['cantidad'], (int)$_POST['variante_id']]);
    header("Location: variantes.php?producto_id=$productoId");
    exit;
}

$variantes = $db->prepare("
    SELECT v.*, COALESCE(i.stock_actual,0) AS stock, i.stock_minimo
    FROM variantes v
    LEFT JOIN inventario i ON v.variante_id = i.variante_id
    WHERE v.producto_id=?
    ORDER BY v.variante_id
");
$variantes->execute([$productoId]);
$variantes = $variantes->fetchAll();
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="productos.php" class="btn btn-sm btn-outline-secondary rounded-pill"><i class="bi bi-arrow-left"></i></a>
    <h5 class="fw-bold mb-0">
        Variantes de <span class="text-primary"><?= htmlspecialchars($producto['nombre']) ?></span>
    </h5>
    <button class="ms-auto btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalVariante">
        <i class="bi bi-plus-lg me-1"></i>Nueva Variante
    </button>
</div>

<?= $msg ?>

<p class="text-muted mb-3">
    Precio base: <strong>Bs. <?= number_format($producto['precio_base'], 2) ?></strong>
    — El precio final = precio base + precio adicional de variante
</p>

<div class="bg-white rounded-3 shadow-sm overflow-hidden">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>SKU</th>
                <th>Color</th>
                <th>Capacidad</th>
                <th>Precio Adicional</th>
                <th>Precio Final</th>
                <th>Stock</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($variantes as $v): ?>
                <tr>
                    <td><code><?= htmlspecialchars($v['sku']) ?></code></td>
                    <td><?= htmlspecialchars($v['color'] ?: '—') ?></td>
                    <td><?= htmlspecialchars($v['capacidad'] ?: '—') ?></td>
                    <td class="<?= $v['precio_adicional'] >= 0 ? 'text-success' : 'text-danger' ?>">
                        <?= $v['precio_adicional'] >= 0 ? '+' : '-' ?>Bs. <?= number_format(abs($v['precio_adicional']), 2) ?>
                    </td>
                    <td class="fw-bold">Bs. <?= number_format($producto['precio_base'] + $v['precio_adicional'], 2) ?></td>
                    <td>
                        <form method="POST" class="d-flex gap-1" style="width:120px">
                            <input type="hidden" name="variante_id" value="<?= $v['variante_id'] ?>">
                            <input type="number" name="cantidad" class="form-control form-control-sm text-center"
                                value="<?= $v['stock'] ?>" min="0" style="width:65px">
                            <button name="upd_stock" class="btn btn-sm btn-outline-success rounded-pill px-2">
                                <i class="bi bi-check2"></i>
                            </button>
                        </form>
                    </td>
                    <td>
                        <a href="variantes.php?producto_id=<?= $productoId ?>&del=<?= $v['variante_id'] ?>"
                            class="btn btn-sm btn-outline-danger rounded-pill"
                            onclick="return confirm('¿Eliminar esta variante?')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$variantes): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">Sin variantes aún.</td>
                </tr>
            <?php endif ?>
        </tbody>
    </table>
</div>

<!-- Modal Nueva Variante -->
<div class="modal fade" id="modalVariante" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Nueva Variante</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-12">
                        <label class="form-label fw-medium">SKU *</label>
                        <input type="text" name="sku" class="form-control" required placeholder="Ej: APEX-IP15-BLK-128">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Color</label>
                        <input type="text" name="color" class="form-control" placeholder="Negro, Blanco...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Capacidad / Tamaño</label>
                        <input type="text" name="capacidad" class="form-control" placeholder="128GB, 256GB...">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-medium">Ajuste de precio (Bs.)</label>
                        <input type="number" name="precio_adicional" class="form-control" step="0.01" value="0">
                        <div class="form-text">Usa valores positivos para subir precio y negativos para bajar precio de la variante.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" name="crear" class="btn btn-primary rounded-pill px-4">Crear</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>