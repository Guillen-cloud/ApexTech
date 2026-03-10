<?php
$pageTitle = 'APEX TECH — Tienda de Tecnología';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/session.php';

$db = getDB();

// ── Filtros ────────────────────────────────────────────────
$buscar     = trim($_GET['buscar']    ?? '');
$categoria  = (int)($_GET['categoria'] ?? 0);
$marca      = (int)($_GET['marca']     ?? 0);
$orden      = $_GET['orden']           ?? 'reciente';

// ── Cargar categorías y marcas para sidebar ────────────────
$categorias = $db->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY nombre")->fetchAll();
$marcas     = $db->query("SELECT * FROM marcas WHERE activo = 1 ORDER BY nombre")->fetchAll();

// ── Query principal con filtros ────────────────────────────
$where  = ["p.activo = 1"];
$params = [];

if (!empty($buscar)) {
    $where[]  = "(p.nombre LIKE ? OR p.descripcion LIKE ?)";
    $params[] = "%$buscar%";
    $params[] = "%$buscar%";
}
if ($categoria > 0) {
    $where[]  = "p.categoria_id = ?";
    $params[] = $categoria;
}
if ($marca > 0) {
    $where[]  = "p.marca_id = ?";
    $params[] = $marca;
}

$orderBy = match ($orden) {
    'precio_asc'  => 'p.precio_base ASC',
    'precio_desc' => 'p.precio_base DESC',
    'nombre'      => 'p.nombre ASC',
    default       => 'p.creado_en DESC'
};

$sql = "SELECT p.*, c.nombre AS categoria_nombre, m.nombre AS marca_nombre,
               MIN(v.variante_id) AS variante_id,
               SUM(i.stock_actual) AS stock_total
        FROM productos p
        JOIN categorias c ON p.categoria_id = c.categoria_id
        JOIN marcas m ON p.marca_id = m.marca_id
        LEFT JOIN variantes v ON v.producto_id = p.producto_id AND v.activo = 1
        LEFT JOIN inventario i ON i.variante_id = v.variante_id
        WHERE " . implode(' AND ', $where) . "
        GROUP BY p.producto_id
        ORDER BY $orderBy";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<!-- ═══ HERO BANNER ═══════════════════════════════════════ -->
<div class="hero-banner">
    <div class="container text-center">
        <h1 class="display-5 fw-bold mb-2">
            <i class="bi bi-cpu-fill text-primary"></i> APEX TECH
        </h1>
        <p class="lead text-white-50 mb-4">
            Los mejores productos tecnológicos al mejor precio de Santa Cruz
        </p>
        <!-- Marcas destacadas -->
        <div class="d-flex justify-content-center gap-4 flex-wrap">
            <?php foreach (array_slice($marcas, 0, 6) as $m): ?>
                <a href="/ApexTech/index.php?marca=<?= $m['marca_id'] ?>"
                    class="text-white-50 text-decoration-none fw-medium small
                          <?= $marca == $m['marca_id'] ? 'text-primary' : '' ?>"
                    style="transition:.2s">
                    <?= htmlspecialchars($m['nombre']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="container mb-5">
    <div class="row g-4">

        <!-- ═══ SIDEBAR FILTROS ═════════════════════════════ -->
        <div class="col-lg-3">
            <div class="filtros-sidebar">
                <h6 class="fw-bold mb-3"><i class="bi bi-funnel text-primary"></i> Filtrar</h6>

                <!-- Categorias -->
                <p class="text-muted small fw-bold text-uppercase mb-2">Categoría</p>
                <div class="list-group list-group-flush mb-3">
                    <a href="/ApexTech/index.php?<?= http_build_query(array_merge($_GET, ['categoria' => 0])) ?>"
                        class="list-group-item list-group-item-action py-1 border-0
                              <?= $categoria == 0 ? 'text-primary fw-bold' : 'text-muted' ?>">
                        Todas las categorías
                    </a>
                    <?php foreach ($categorias as $cat): ?>
                        <a href="/ApexTech/index.php?<?= http_build_query(array_merge($_GET, ['categoria' => $cat['categoria_id']])) ?>"
                            class="list-group-item list-group-item-action py-1 border-0
                                  <?= $categoria == $cat['categoria_id'] ? 'text-primary fw-bold' : 'text-muted' ?>">
                            <?= htmlspecialchars($cat['nombre']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Marcas -->
                <p class="text-muted small fw-bold text-uppercase mb-2">Marca</p>
                <div class="list-group list-group-flush">
                    <a href="/ApexTech/index.php?<?= http_build_query(array_merge($_GET, ['marca' => 0])) ?>"
                        class="list-group-item list-group-item-action py-1 border-0
                              <?= $marca == 0 ? 'text-primary fw-bold' : 'text-muted' ?>">
                        Todas las marcas
                    </a>
                    <?php foreach ($marcas as $mar): ?>
                        <a href="/ApexTech/index.php?<?= http_build_query(array_merge($_GET, ['marca' => $mar['marca_id']])) ?>"
                            class="list-group-item list-group-item-action py-1 border-0
                                  <?= $marca == $mar['marca_id'] ? 'text-primary fw-bold' : 'text-muted' ?>">
                            <?= htmlspecialchars($mar['nombre']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ═══ GRID DE PRODUCTOS ════════════════════════════ -->
        <div class="col-lg-9">

            <!-- Barra superior -->
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <p class="mb-0 text-muted">
                    <strong><?= count($productos) ?></strong> productos encontrados
                    <?= !empty($buscar) ? ' para <em>"' . htmlspecialchars($buscar) . '"</em>' : '' ?>
                </p>
                <form method="GET" class="d-flex align-items-center gap-2">
                    <?php if ($categoria): ?><input type="hidden" name="categoria" value="<?= $categoria ?>"><?php endif; ?>
                    <?php if ($marca):     ?><input type="hidden" name="marca" value="<?= $marca ?>"><?php endif; ?>
                    <?php if ($buscar):    ?><input type="hidden" name="buscar" value="<?= htmlspecialchars($buscar) ?>"><?php endif; ?>
                    <select name="orden" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="reciente" <?= $orden == 'reciente'    ? 'selected' : '' ?>>Más recientes</option>
                        <option value="precio_asc" <?= $orden == 'precio_asc'  ? 'selected' : '' ?>>Precio: menor a mayor</option>
                        <option value="precio_desc" <?= $orden == 'precio_desc' ? 'selected' : '' ?>>Precio: mayor a menor</option>
                        <option value="nombre" <?= $orden == 'nombre'      ? 'selected' : '' ?>>Nombre A-Z</option>
                    </select>
                </form>
            </div>

            <?php if (empty($productos)): ?>
                <div class="text-center py-5">
                    <i class="bi bi-search display-1 text-muted"></i>
                    <h5 class="mt-3 text-muted">No se encontraron productos</h5>
                    <a href="/ApexTech/index.php" class="btn btn-primary mt-2 rounded-pill">Ver todos</a>
                </div>
            <?php else: ?>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-4">
                    <?php foreach ($productos as $p): ?>
                        <?php
                        $stockTotal = (int)$p['stock_total'];
                        $stockClass = $stockTotal === 0 ? 'stock-empty' : ($stockTotal <= 5 ? 'stock-bajo' : 'stock-ok');
                        $stockText  = $stockTotal === 0 ? 'Sin stock' : ($stockTotal <= 5 ? "Últimas {$stockTotal} unidades" : 'Disponible');
                        $stockIcon  = $stockTotal === 0 ? 'bi-x-circle' : ($stockTotal <= 5 ? 'bi-exclamation-circle' : 'bi-check-circle');
                        ?>
                        <div class="col">
                            <div class="card product-card h-100 shadow-sm">

                                <!-- Imagen -->
                                <a href="/ApexTech/producto.php?id=<?= $p['producto_id'] ?>">
                                    <?php if (!empty($p['imagen_url'])): ?>
                                        <img src="<?= htmlspecialchars($p['imagen_url']) ?>"
                                            class="card-img-top" alt="<?= htmlspecialchars($p['nombre']) ?>">
                                    <?php else: ?>
                                        <div class="card-img-top d-flex align-items-center justify-content-center bg-light"
                                            style="height:200px;">
                                            <i class="bi bi-box-seam display-3 text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </a>

                                <div class="card-body d-flex flex-column">
                                    <!-- Badges -->
                                    <div class="d-flex gap-1 mb-2">
                                        <span class="badge-categoria"><?= htmlspecialchars($p['categoria_nombre']) ?></span>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size:.72rem;border-radius:20px;padding:3px 10px;">
                                            <?= htmlspecialchars($p['marca_nombre']) ?>
                                        </span>
                                    </div>

                                    <!-- Nombre -->
                                    <h6 class="card-title fw-semibold mb-1">
                                        <a href="/ApexTech/producto.php?id=<?= $p['producto_id'] ?>"
                                            class="text-dark text-decoration-none">
                                            <?= htmlspecialchars($p['nombre']) ?>
                                        </a>
                                    </h6>

                                    <!-- Stock -->
                                    <small class="<?= $stockClass ?> mb-2">
                                        <i class="bi <?= $stockIcon ?>"></i> <?= $stockText ?>
                                    </small>

                                    <!-- Precio -->
                                    <div class="mt-auto">
                                        <div class="precio mb-2">
                                            $<?= number_format($p['precio_base'], 2) ?> <small class="text-muted fs-6">USD</small>
                                        </div>

                                        <?php if ($stockTotal > 0): ?>
                                            <button class="btn btn-primary w-100 btn-carrito"
                                                onclick="agregarCarrito(<?= $p['variante_id'] ?>)">
                                                <i class="bi bi-cart-plus me-1"></i> Agregar al carrito
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-secondary w-100" disabled>
                                                <i class="bi bi-x-circle me-1"></i> Sin stock
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Ver detalle -->
                                <div class="card-footer bg-transparent border-0 pt-0 pb-3">
                                    <a href="/ApexTech/producto.php?id=<?= $p['producto_id'] ?>"
                                        class="btn btn-outline-secondary btn-sm w-100 rounded-pill">
                                        <i class="bi bi-eye"></i> Ver detalle
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Botón scroll top -->
<button id="btnScrollTop" class="btn btn-primary">
    <i class="bi bi-arrow-up"></i>
</button>

<?php include __DIR__ . '/includes/footer.php'; ?>