<?php
$pageTitle    = 'Productos — Admin APEX TECH';
$paginaActiva = 'productos';
require_once __DIR__ . '/../includes/admin_header.php';

$db = getDB();
$msg = '';

// ── Eliminar ───────────────────────────────────────────────
if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    $db->prepare("UPDATE productos SET activo = 0 WHERE producto_id = ?")->execute([$id]);
    header('Location: productos.php?msg=eliminado');
    exit;
}
if (isset($_GET['msg'])) {
    $msgs = [
        'creado'   => ['success', 'Producto creado correctamente.'],
        'editado'  => ['success', 'Producto actualizado.'],
        'eliminado' => ['warning', 'Producto desactivado.'],
    ];
    if (isset($msgs[$_GET['msg']])) {
        [$tipo, $texto] = $msgs[$_GET['msg']];
        $msg = "<div class='alert alert-$tipo alert-dismissible fade show'>$texto <button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}

// ── Listar productos ───────────────────────────────────────
$buscar = trim($_GET['buscar'] ?? '');
$params = [];
$where  = "p.activo = 1";
if ($buscar) {
    $where    .= " AND p.nombre LIKE ?";
    $params[]  = "%$buscar%";
}

$stmt = $db->prepare("
    SELECT p.*, c.nombre AS categoria, m.nombre AS marca,
           COUNT(DISTINCT v.variante_id) AS num_variantes,
           COALESCE(SUM(i.stock_actual),0) AS stock_total
    FROM productos p
    JOIN categorias c ON c.categoria_id = p.categoria_id
    JOIN marcas m ON m.marca_id = p.marca_id
    LEFT JOIN variantes v ON v.producto_id = p.producto_id AND v.activo = 1
    LEFT JOIN inventario i ON i.variante_id = v.variante_id
    WHERE $where
    GROUP BY p.producto_id
    ORDER BY p.creado_en DESC
");
$stmt->execute($params);
$productos = $stmt->fetchAll();

// Para el formulario
$categorias = $db->query("SELECT * FROM categorias WHERE activo=1 ORDER BY nombre")->fetchAll();
$marcas     = $db->query("SELECT * FROM marcas WHERE activo=1 ORDER BY nombre")->fetchAll();
?>

<?= $msg ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-box-seam text-primary me-2"></i>Productos (<?= count($productos) ?>)</h5>
    <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalProducto">
        <i class="bi bi-plus-lg me-1"></i> Nuevo Producto
    </button>
</div>

<!-- Buscador -->
<form method="GET" class="mb-3 d-flex gap-2">
    <input type="text" name="buscar" class="form-control" style="max-width:300px;"
        placeholder="Buscar producto..." value="<?= htmlspecialchars($buscar) ?>">
    <button class="btn btn-outline-primary rounded-pill px-3">Buscar</button>
    <?php if ($buscar): ?><a href="productos.php" class="btn btn-outline-secondary rounded-pill px-3">Limpiar</a><?php endif; ?>
</form>

<!-- Tabla -->
<div class="bg-white rounded-3 shadow-sm overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Imagen</th>
                    <th>Nombre</th>
                    <th>Categoría</th>
                    <th>Marca</th>
                    <th>Precio Base</th>
                    <th>Variantes</th>
                    <th>Stock Total</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productos as $p): ?>
                    <tr>
                        <td>
                            <?php if (!empty($p['imagen_url'])): ?>
                                <?php
                                $img = trim((string)$p['imagen_url']);
                                $imgSrc = (preg_match('#^https?://#i', $img) || str_starts_with($img, '/'))
                                    ? $img
                                    : '/ApexTech/' . ltrim($img, '/');
                                ?>
                                <img src="<?= htmlspecialchars($imgSrc) ?>"
                                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex';"
                                    style="width:45px;height:45px;object-fit:contain;" alt="<?= htmlspecialchars($p['nombre']) ?>">
                                <div class="bg-light rounded align-items-center justify-content-center"
                                    style="width:45px;height:45px;display:none;">
                                    <i class="bi bi-image text-muted"></i>
                                </div>
                            <?php else: ?>
                                <div class="bg-light rounded d-flex align-items-center justify-content-center"
                                    style="width:45px;height:45px;">
                                    <i class="bi bi-image text-muted"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="fw-medium"><?= htmlspecialchars($p['nombre']) ?></td>
                        <td><span class="badge bg-primary bg-opacity-10 text-primary"><?= htmlspecialchars($p['categoria']) ?></span></td>
                        <td class="text-muted"><?= htmlspecialchars($p['marca']) ?></td>
                        <td class="fw-bold text-primary">Bs. <?= number_format($p['precio_base'], 2) ?></td>
                        <td class="text-center"><?= $p['num_variantes'] ?></td>
                        <td>
                            <span class="badge <?= $p['stock_total'] == 0 ? 'bg-danger' : ($p['stock_total'] <= 10 ? 'bg-warning text-dark' : 'bg-success') ?>">
                                <?= $p['stock_total'] ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="variantes.php?producto_id=<?= $p['producto_id'] ?>"
                                    class="btn btn-sm btn-outline-info rounded-pill" title="Variantes">
                                    <i class="bi bi-layers"></i>
                                </a>
                                <a href="editar_producto.php?id=<?= $p['producto_id'] ?>"
                                    class="btn btn-sm btn-outline-warning rounded-pill" title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="productos.php?eliminar=<?= $p['producto_id'] ?>"
                                    class="btn btn-sm btn-outline-danger rounded-pill"
                                    data-confirm="¿Desactivar este producto?" title="Eliminar">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No hay productos registrados</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Nuevo Producto -->
<div class="modal fade" id="modalProducto" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="guardar_producto.php">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle text-primary me-2"></i>Nuevo Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-medium">Nombre *</label>
                            <input type="text" name="nombre" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Precio Base (Bs.) *</label>
                            <div class="input-group">
                                <span class="input-group-text">Bs.</span>
                                <input type="number" name="precio_base" class="form-control"
                                    step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Categoría *</label>
                            <select name="categoria_id" class="form-select" required>
                                <option value="">Seleccionar...</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= $cat['categoria_id'] ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Marca *</label>
                            <select name="marca_id" class="form-select" required>
                                <option value="">Seleccionar...</option>
                                <?php foreach ($marcas as $mar): ?>
                                    <option value="<?= $mar['marca_id'] ?>"><?= htmlspecialchars($mar['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Descripción</label>
                            <textarea name="descripcion" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">URL de Imagen</label>
                            <input type="text" name="imagen_url" class="form-control"
                                placeholder="https://...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">
                        <i class="bi bi-save me-1"></i>Guardar Producto
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>