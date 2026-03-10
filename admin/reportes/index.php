<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
requiereAdmin();
$db = getDB();

$pageTitle    = 'Reportes — Admin APEX TECH';
$paginaActiva = 'reportes';
require_once __DIR__ . '/../includes/admin_header.php';

// ── Filtros ────────────────────────────────────────────────────────────────
$desde        = $_GET['desde']   ?? date('Y-m-01');
$hasta        = $_GET['hasta']   ?? date('Y-m-d');
$filtroEstado = $_GET['estado']  ?? '';
$filtroMetodo = $_GET['metodo']  ?? '';

$where  = "pe.estado != 'cancelado' AND DATE(pe.fecha_pedido) BETWEEN :desde AND :hasta";
$params = [':desde' => $desde, ':hasta' => $hasta];
if ($filtroEstado) {
    $where .= ' AND pe.estado = :estado';
    $params[':estado'] = $filtroEstado;
}
if ($filtroMetodo) {
    $where .= ' AND pe.metodo_pago = :metodo';
    $params[':metodo'] = $filtroMetodo;
}

// ── Ventas diarias ─────────────────────────────────────────────────────────
$stmtVd = $db->prepare("
    SELECT DATE(pe.fecha_pedido) AS dia, COUNT(*) AS total_pedidos, SUM(pe.total) AS ventas
    FROM pedidos pe WHERE $where
    GROUP BY dia ORDER BY dia
");
$stmtVd->execute($params);
$ventasDiarias = $stmtVd->fetchAll();

// ── Top 5 productos ─────────────────────────────────────────────────────────
$stmtTop = $db->prepare("
    SELECT p.nombre, SUM(dp.cantidad) AS unidades, SUM(dp.subtotal) AS ingresos
    FROM detalle_pedido dp
    JOIN variantes v  ON dp.variante_id = v.variante_id
    JOIN productos p  ON v.producto_id  = p.producto_id
    JOIN pedidos pe   ON dp.pedido_id   = pe.pedido_id
    WHERE $where
    GROUP BY p.producto_id ORDER BY unidades DESC LIMIT 5
");
$stmtTop->execute($params);
$topProductos = $stmtTop->fetchAll();

// ── Ventas por categoría ────────────────────────────────────────────────────
$stmtCat = $db->prepare("
    SELECT cat.nombre, SUM(dp.subtotal) AS total
    FROM detalle_pedido dp
    JOIN variantes v   ON dp.variante_id  = v.variante_id
    JOIN productos p   ON v.producto_id   = p.producto_id
    JOIN categorias cat ON p.categoria_id = cat.categoria_id
    JOIN pedidos pe    ON dp.pedido_id    = pe.pedido_id
    WHERE $where
    GROUP BY cat.categoria_id ORDER BY total DESC
");
$stmtCat->execute($params);
$porCategoria = $stmtCat->fetchAll();

// ── Ventas por método de pago ───────────────────────────────────────────────
$stmtMet = $db->prepare("
    SELECT pe.metodo_pago, COUNT(*) AS pedidos, SUM(pe.total) AS total
    FROM pedidos pe WHERE $where
    GROUP BY pe.metodo_pago ORDER BY total DESC
");
$stmtMet->execute($params);
$porMetodo = $stmtMet->fetchAll();

// ── Top 5 clientes ──────────────────────────────────────────────────────────
$stmtCli = $db->prepare("
    SELECT CONCAT(u.nombre,' ',u.apellido) AS cliente, u.email,
           COUNT(pe.pedido_id) AS pedidos, SUM(pe.total) AS total_compras
    FROM pedidos pe
    JOIN usuarios u ON pe.usuario_id = u.usuario_id
    WHERE $where
    GROUP BY u.usuario_id ORDER BY total_compras DESC LIMIT 5
");
$stmtCli->execute($params);
$topClientes = $stmtCli->fetchAll();

// ── Stock bajo (alerta) ─────────────────────────────────────────────────────
$stockBajo = $db->query("
    SELECT p.nombre AS producto, v.color, v.capacidad, v.sku,
           i.stock_actual, i.stock_minimo
    FROM inventario i
    JOIN variantes v ON i.variante_id = v.variante_id
    JOIN productos p ON v.producto_id = p.producto_id
    WHERE i.stock_actual <= i.stock_minimo
    ORDER BY i.stock_actual ASC LIMIT 10
")->fetchAll();

// ── Resumen general del período ─────────────────────────────────────────────
$stmtRes = $db->prepare("
    SELECT
        COUNT(*)                                           AS total_pedidos,
        SUM(pe.total)                                      AS ingresos,
        AVG(pe.total)                                      AS ticket_promedio,
        COUNT(DISTINCT pe.usuario_id)                      AS clientes_activos
    FROM pedidos pe WHERE $where
");
$stmtRes->execute($params);
$resumen = $stmtRes->fetch();

// Tasa de cancelación (sin filtro estado para que sea real)
$stmtCancel = $db->prepare("
    SELECT COUNT(*) AS total,
           SUM(CASE WHEN estado='cancelado' THEN 1 ELSE 0 END) AS cancelados
    FROM pedidos
    WHERE DATE(fecha_pedido) BETWEEN :desde AND :hasta
");
$stmtCancel->execute([':desde' => $desde, ':hasta' => $hasta]);
$cancelData = $stmtCancel->fetch();
$tasaCancel = $cancelData['total'] > 0
    ? round($cancelData['cancelados'] / $cancelData['total'] * 100, 1) : 0;

// Métodos disponibles para filtro
$metodosDisp = $db->query("SELECT DISTINCT metodo_pago FROM pedidos WHERE metodo_pago IS NOT NULL ORDER BY metodo_pago")->fetchAll(PDO::FETCH_COLUMN);

// ── JSON para charts ────────────────────────────────────────────────────────
$labelsVentas  = json_encode(array_column($ventasDiarias, 'dia'));
$dataVentas    = json_encode(array_column($ventasDiarias, 'ventas'));
$labelsTopProd = json_encode(array_column($topProductos,  'nombre'));
$dataTopProd   = json_encode(array_column($topProductos,  'unidades'));
$labelsCateg   = json_encode(array_column($porCategoria,  'nombre'));
$dataCateg     = json_encode(array_column($porCategoria,  'total'));
$labelsMetodo  = json_encode(array_column($porMetodo,     'metodo_pago'));
$dataMetodo    = json_encode(array_column($porMetodo,     'total'));
?>

<!-- ── Filtros ─────────────────────────────────────────────────────────────── -->
<div class="bg-white rounded-3 shadow-sm p-3 mb-4">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-12">
            <div class="d-flex gap-2 flex-wrap mb-2">
                <?php
                $atajos = [
                    'Hoy'         => [date('Y-m-d'), date('Y-m-d')],
                    'Esta semana' => [date('Y-m-d', strtotime('monday this week')), date('Y-m-d')],
                    'Este mes'    => [date('Y-m-01'), date('Y-m-d')],
                    'Mes anterior' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
                    'Este año'    => [date('Y-01-01'), date('Y-m-d')],
                ];
                foreach ($atajos as $label => [$d, $h]):
                    $active = ($desde === $d && $hasta === $h) ? 'btn-primary' : 'btn-outline-secondary';
                ?>
                    <a href="?desde=<?= $d ?>&hasta=<?= $h ?>" class="btn btn-sm rounded-pill <?= $active ?>"><?= $label ?></a>
                <?php endforeach ?>
            </div>
        </div>
        <div class="col-auto">
            <label class="form-label small fw-medium mb-1">Desde</label>
            <input type="date" name="desde" class="form-control form-control-sm" value="<?= $desde ?>">
        </div>
        <div class="col-auto">
            <label class="form-label small fw-medium mb-1">Hasta</label>
            <input type="date" name="hasta" class="form-control form-control-sm" value="<?= $hasta ?>">
        </div>
        <div class="col-auto">
            <label class="form-label small fw-medium mb-1">Estado</label>
            <select name="estado" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php foreach (['pendiente', 'procesando', 'enviado', 'entregado'] as $e): ?>
                    <option value="<?= $e ?>" <?= $filtroEstado === $e ? 'selected' : '' ?>><?= ucfirst($e) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-auto">
            <label class="form-label small fw-medium mb-1">Método pago</label>
            <select name="metodo" class="form-select form-select-sm">
                <option value="">Todos</option>
                <?php foreach ($metodosDisp as $m): ?>
                    <option value="<?= $m ?>" <?= $filtroMetodo === $m ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $m)) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-primary btn-sm rounded-pill px-3">
                <i class="bi bi-funnel me-1"></i>Filtrar
            </button>
            <a href="index.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 ms-1">
                <i class="bi bi-x-circle me-1"></i>Limpiar
            </a>
        </div>
        <div class="col-auto ms-auto">
            <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="bi bi-printer me-1"></i>Imprimir
            </button>
        </div>
    </form>
</div>

<!-- ── KPIs ───────────────────────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <?php
    $kpis = [
        ['label' => 'Ingresos del período', 'val' => 'Bs. ' . number_format($resumen['ingresos'] ?? 0, 2),         'icon' => 'cash-coin',      'color' => 'success'],
        ['label' => 'Pedidos',              'val' => (int)($resumen['total_pedidos'] ?? 0),                      'icon' => 'bag-check',      'color' => 'primary'],
        ['label' => 'Ticket promedio',      'val' => 'Bs. ' . number_format($resumen['ticket_promedio'] ?? 0, 2),   'icon' => 'calculator',     'color' => 'info'],
        ['label' => 'Clientes activos',     'val' => (int)($resumen['clientes_activos'] ?? 0),                   'icon' => 'people',         'color' => 'warning'],
        ['label' => 'Tasa cancelación',     'val' => $tasaCancel . '%',                                          'icon' => 'x-circle',       'color' => $tasaCancel > 15 ? 'danger' : 'secondary'],
        ['label' => 'Stock bajo',           'val' => count($stockBajo) . ' vars.',                               'icon' => 'archive',        'color' => count($stockBajo) > 0 ? 'danger' : 'success'],
    ];
    foreach ($kpis as $k): ?>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="bg-white rounded-3 shadow-sm p-3 border-start border-4 border-<?= $k['color'] ?> h-100">
                <div class="small text-muted"><?= $k['label'] ?></div>
                <div class="fs-5 fw-bold text-<?= $k['color'] ?> mt-1"><?= $k['val'] ?></div>
                <div class="text-end mt-1"><i class="bi bi-<?= $k['icon'] ?> text-<?= $k['color'] ?> opacity-25 fs-2"></i></div>
            </div>
        </div>
    <?php endforeach ?>
</div>

<!-- ── Gráficos fila 1: ventas diarias + método pago ─────────────────────── -->
<div class="row g-4 mb-4">
    <div class="col-md-8">
        <div class="bg-white rounded-3 shadow-sm p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-graph-up-arrow text-primary me-1"></i>Ventas diarias — período</h6>
            <?php if (empty($ventasDiarias)): ?>
                <p class="text-muted text-center py-4">Sin datos en el período seleccionado</p>
            <?php else: ?>
                <canvas id="chartVentas" height="90"></canvas>
            <?php endif ?>
        </div>
    </div>
    <div class="col-md-4">
        <div class="bg-white rounded-3 shadow-sm p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-credit-card text-primary me-1"></i>Ingresos por método de pago</h6>
            <?php if (empty($porMetodo)): ?>
                <p class="text-muted text-center py-4">Sin datos</p>
            <?php else: ?>
                <canvas id="chartMetodo" height="180"></canvas>
                <table class="table table-sm mt-3 mb-0">
                    <?php foreach ($porMetodo as $m): ?>
                        <tr>
                            <td class="text-capitalize small"><?= ucwords(str_replace('_', ' ', $m['metodo_pago'])) ?></td>
                            <td class="text-end fw-bold small text-success">Bs. <?= number_format($m['total'], 2) ?></td>
                            <td class="text-end text-muted small"><?= $m['pedidos'] ?> ped.</td>
                        </tr>
                    <?php endforeach ?>
                </table>
            <?php endif ?>
        </div>
    </div>
</div>

<!-- ── Gráficos fila 2: top productos + categoría ────────────────────────── -->
<div class="row g-4 mb-4">
    <div class="col-md-5">
        <div class="bg-white rounded-3 shadow-sm p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart text-primary me-1"></i>Top 5 Productos más vendidos</h6>
            <?php if (empty($topProductos)): ?>
                <p class="text-muted text-center py-4">Sin datos</p>
            <?php else: ?>
                <canvas id="chartTopProd" height="160"></canvas>
            <?php endif ?>
        </div>
    </div>
    <div class="col-md-3">
        <div class="bg-white rounded-3 shadow-sm p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart text-primary me-1"></i>Ventas por Categoría</h6>
            <?php if (empty($porCategoria)): ?>
                <p class="text-muted text-center py-4">Sin datos</p>
            <?php else: ?>
                <canvas id="chartCateg" height="200"></canvas>
            <?php endif ?>
        </div>
    </div>
    <div class="col-md-4">
        <div class="bg-white rounded-3 shadow-sm p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-trophy text-warning me-1"></i>Top 5 Productos — Detalle</h6>
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Producto</th>
                        <th class="text-center">Uds.</th>
                        <th class="text-end">Ingresos</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1;
                    foreach ($topProductos as $tp): ?>
                        <tr>
                            <td><span class="badge bg-primary rounded-pill"><?= $i++ ?></span></td>
                            <td class="small"><?= htmlspecialchars($tp['nombre']) ?></td>
                            <td class="text-center fw-bold"><?= $tp['unidades'] ?></td>
                            <td class="text-end fw-bold text-success small">Bs. <?= number_format($tp['ingresos'], 2) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ── Top clientes + Stock bajo ─────────────────────────────────────────── -->
<div class="row g-4">
    <div class="col-md-6">
        <div class="bg-white rounded-3 shadow-sm p-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-person-check text-primary me-1"></i>Top 5 Mejores Clientes del período</h6>
            <?php if (empty($topClientes)): ?>
                <p class="text-muted text-center py-3">Sin datos</p>
            <?php else: ?>
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Cliente</th>
                            <th class="text-center">Pedidos</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1;
                        foreach ($topClientes as $cl): ?>
                            <tr>
                                <td><span class="badge bg-warning text-dark rounded-pill"><?= $i++ ?></span></td>
                                <td>
                                    <div class="fw-medium small"><?= htmlspecialchars($cl['cliente']) ?></div>
                                    <div class="text-muted" style="font-size:.75rem"><?= htmlspecialchars($cl['email']) ?></div>
                                </td>
                                <td class="text-center"><?= $cl['pedidos'] ?></td>
                                <td class="text-end fw-bold text-success">Bs. <?= number_format($cl['total_compras'], 2) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            <?php endif ?>
        </div>
    </div>
    <div class="col-md-6">
        <div class="bg-white rounded-3 shadow-sm p-3">
            <h6 class="fw-bold mb-3">
                <i class="bi bi-exclamation-triangle text-danger me-1"></i>
                Stock bajo o agotado
                <?php if (count($stockBajo)): ?>
                    <span class="badge bg-danger ms-1"><?= count($stockBajo) ?></span>
                <?php endif ?>
            </h6>
            <?php if (empty($stockBajo)): ?>
                <div class="text-center py-3">
                    <i class="bi bi-check-circle text-success fs-2"></i>
                    <p class="text-muted mt-2 mb-0">Todo el stock está en nivel normal</p>
                </div>
            <?php else: ?>
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Producto / Variante</th>
                            <th class="text-center">Actual</th>
                            <th class="text-center">Mínimo</th>
                            <th>SKU</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stockBajo as $s): ?>
                            <tr>
                                <td>
                                    <div class="fw-medium small"><?= htmlspecialchars($s['producto']) ?></div>
                                    <div class="text-muted" style="font-size:.75rem"><?= htmlspecialchars(implode('/', array_filter([$s['color'], $s['capacidad']]))) ?></div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-<?= $s['stock_actual'] == 0 ? 'danger' : 'warning' ?> text-<?= $s['stock_actual'] == 0 ? 'white' : 'dark' ?>">
                                        <?= $s['stock_actual'] ?>
                                    </span>
                                </td>
                                <td class="text-center text-muted small"><?= $s['stock_minimo'] ?></td>
                                <td><code class="small"><?= htmlspecialchars($s['sku']) ?></code></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            <?php endif ?>
        </div>
    </div>
</div>

<?php
$extraJs = <<<JS
const colores = ['#0d6efd','#198754','#ffc107','#dc3545','#0dcaf0','#6f42c1','#fd7e14','#20c997'];

// Ventas diarias
if (document.getElementById('chartVentas')) {
    new Chart(document.getElementById('chartVentas'), {
        type: 'line',
        data: {
            labels: $labelsVentas,
            datasets: [{
                label: 'Bs. en ventas',
                data: $dataVentas,
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13,110,253,0.08)',
                fill: true, tension: 0.4, pointRadius: 4
            }]
        },
        options: {responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true, ticks:{callback:v=>'Bs. '+v.toLocaleString()}}}}
    });
}

// Método de pago
if (document.getElementById('chartMetodo')) {
    new Chart(document.getElementById('chartMetodo'), {
        type: 'doughnut',
        data: { labels: $labelsMetodo, datasets: [{data: $dataMetodo, backgroundColor: colores}] },
        options: {responsive:true, plugins:{legend:{position:'bottom'}}}
    });
}

// Top productos
if (document.getElementById('chartTopProd')) {
    new Chart(document.getElementById('chartTopProd'), {
        type: 'bar',
        data: {
            labels: $labelsTopProd,
            datasets: [{label:'Unidades',data:$dataTopProd,backgroundColor:colores}]
        },
        options: {indexAxis:'y',responsive:true,plugins:{legend:{display:false}},scales:{x:{beginAtZero:true}}}
    });
}

// Categorías
if (document.getElementById('chartCateg')) {
    new Chart(document.getElementById('chartCateg'), {
        type: 'doughnut',
        data: { labels: $labelsCateg, datasets: [{data:$dataCateg,backgroundColor:colores}] },
        options: {responsive:true, plugins:{legend:{position:'bottom'}}}
    });
}
JS;
?>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>