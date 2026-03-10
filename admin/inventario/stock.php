<?php
$pageTitle    = 'Inventario / Stock — Admin APEX TECH';
$paginaActiva = 'inventario';
require_once __DIR__ . '/../includes/admin_header.php';
$db = getDB();

// Actualizar stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['variante_id'])) {
    $vid        = (int)$_POST['variante_id'];
    $stock      = max(0, (int)$_POST['stock_actual']);
    $stock_min  = max(0, (int)$_POST['stock_minimo']);
    $db->prepare("UPDATE inventario SET stock_actual=?, stock_minimo=? WHERE variante_id=?")->execute([$stock, $stock_min, $vid]);
    header('Location: stock.php?msg=ok');
    exit;
}

$filtro  = $_GET['filtro'] ?? 'todos';
$having  = match ($filtro) {
    'critico'  => 'HAVING i.stock_actual > 0 AND i.stock_actual <= i.stock_minimo',
    'agotado'  => 'HAVING i.stock_actual = 0',
    default    => '',
};

$inventario = $db->query("
    SELECT pr.nombre AS producto, pr.imagen_url,
           v.variante_id, v.sku, v.color, v.capacidad, v.modelo,
           i.stock_actual, i.stock_minimo, i.actualizado_en
    FROM inventario i
    JOIN variantes v ON v.variante_id = i.variante_id
    JOIN productos pr ON pr.producto_id = v.producto_id
    WHERE v.activo=1 AND pr.activo=1
    $having
    ORDER BY i.stock_actual ASC
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-archive text-primary me-2"></i>Inventario</h5>
    <div class="btn-group">
        <a href="stock.php?filtro=todos" class="btn btn-sm <?= $filtro == 'todos'   ? 'btn-primary' : 'btn-outline-primary' ?> rounded-pill-start">Todos</a>
        <a href="stock.php?filtro=critico" class="btn btn-sm <?= $filtro == 'critico' ? 'btn-warning text-dark' : 'btn-outline-warning' ?>">⚠ Crítico</a>
        <a href="stock.php?filtro=agotado" class="btn btn-sm <?= $filtro == 'agotado' ? 'btn-danger'  : 'btn-outline-danger'  ?> rounded-pill-end">✖ Agotado</a>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">Stock actualizado <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="bg-white rounded-3 shadow-sm overflow-hidden">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Producto</th>
                <th>SKU</th>
                <th>Variante</th>
                <th>Stock Actual</th>
                <th>Stock Mínimo</th>
                <th>Estado</th>
                <th>Actualizado</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inventario as $item): ?>
                <?php
                $s = (int)$item['stock_actual'];
                $m = (int)$item['stock_minimo'];
                $estado = $s === 0 ? ['danger', 'Agotado'] : ($s <= $m ? ['warning', 'Bajo'] : ['success', 'OK']);
                $label  = trim(implode(' / ', array_filter([$item['color'], $item['capacidad'], $item['modelo']]))) ?: 'Estándar';
                ?>
                <tr>
                    <td class="fw-medium small"><?= htmlspecialchars($item['producto']) ?></td>
                    <td><code class="small"><?= htmlspecialchars($item['sku']) ?></code></td>
                    <td class="text-muted small"><?= htmlspecialchars($label) ?></td>
                    <td class="fw-bold"><?= $s ?></td>
                    <td class="text-muted"><?= $m ?></td>
                    <td><span class="badge bg-<?= $estado[0] ?> <?= $estado[0] === 'warning' ? 'text-dark' : '' ?>"><?= $estado[1] ?></span></td>
                    <td class="text-muted small"><?= date('d/m/Y', strtotime($item['actualizado_en'])) ?></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary rounded-pill"
                            data-bs-toggle="modal"
                            data-bs-target="#modalStock"
                            data-vid="<?= $item['variante_id'] ?>"
                            data-stock="<?= $s ?>"
                            data-min="<?= $m ?>"
                            data-nombre="<?= htmlspecialchars($item['producto'] . ' — ' . $label) ?>">
                            <i class="bi bi-pencil"></i> Editar
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal editar stock -->
<div class="modal fade" id="modalStock" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="variante_id" id="modalVid">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Editar Stock</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3" id="modalNombre"></p>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Stock Actual</label>
                        <input type="number" name="stock_actual" id="modalStock" class="form-control" min="0" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-medium">Stock Mínimo</label>
                        <input type="number" name="stock_minimo" id="modalMin" class="form-control" min="0" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-pill btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary rounded-pill btn-sm px-3">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.getElementById('modalStock').addEventListener('show.bs.modal', function(e) {
        const btn = e.relatedTarget;
        document.getElementById('modalVid').value = btn.dataset.vid;
        document.getElementById('modalStock').value = btn.dataset.stock;
        document.getElementById('modalMin').value = btn.dataset.min;
        document.getElementById('modalNombre').textContent = btn.dataset.nombre;
    });
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>