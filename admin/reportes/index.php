<?php
$pageTitle    = 'Reportes — Admin APEX TECH';
$paginaActiva = 'reportes';
require_once __DIR__ . '/../includes/admin_header.php';
$db = getDB();

$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');

// Ventas diarias en rango
$ventasDiarias = $db->prepare("
    SELECT DATE(fecha_pedido) AS dia, COUNT(*) AS total_pedidos, SUM(total) AS ventas
    FROM pedidos
    WHERE estado NOT IN ('cancelado') AND DATE(fecha_pedido) BETWEEN ? AND ?
    GROUP BY dia ORDER BY dia
");
$ventasDiarias->execute([$desde, $hasta]);
$ventasDiarias = $ventasDiarias->fetchAll();

// Top 5 productos más vendidos
$topProductos = $db->query("
    SELECT p.nombre, SUM(dp.cantidad) AS unidades, SUM(dp.subtotal) AS ingresos
    FROM detalle_pedido dp
    JOIN variantes v ON dp.variante_id = v.variante_id
    JOIN productos p ON v.producto_id = p.producto_id
    JOIN pedidos pe ON dp.pedido_id = pe.pedido_id
    WHERE pe.estado NOT IN ('cancelado')
    GROUP BY p.producto_id
    ORDER BY unidades DESC LIMIT 5
")->fetchAll();

// Ventas por categoría
$porCategoria = $db->query("
    SELECT cat.nombre, SUM(dp.subtotal) AS total
    FROM detalle_pedido dp
    JOIN variantes v ON dp.variante_id = v.variante_id
    JOIN productos p ON v.producto_id = p.producto_id
    JOIN categorias cat ON p.categoria_id = cat.categoria_id
    JOIN pedidos pe ON dp.pedido_id = pe.pedido_id
    WHERE pe.estado NOT IN ('cancelado')
    GROUP BY cat.categoria_id ORDER BY total DESC
")->fetchAll();

// Resumen general
$resumen = $db->query("
    SELECT
        SUM(CASE WHEN estado!='cancelado' THEN total ELSE 0 END) AS ingresos_totales,
        COUNT(DISTINCT usuario_id) AS clientes_activos,
        COUNT(*) AS total_pedidos,
        SUM(CASE WHEN estado='cancelado' THEN 1 ELSE 0 END) AS cancelados
    FROM pedidos
")->fetch();

// JSON para charts
$labelsVentas  = json_encode(array_column($ventasDiarias, 'dia'));
$dataVentas    = json_encode(array_column($ventasDiarias, 'ventas'));
$labelsTopProd = json_encode(array_column($topProductos, 'nombre'));
$dataTopProd   = json_encode(array_column($topProductos, 'unidades'));
$labelsCateg   = json_encode(array_column($porCategoria, 'nombre'));
$dataCateg     = json_encode(array_column($porCategoria, 'total'));

$extraJs = <<<JS
const colores = ['#0d6efd','#198754','#ffc107','#dc3545','#0dcaf0','#6f42c1','#fd7e14'];

// Chart ventas diarias
new Chart(document.getElementById('chartVentas'), {
    type: 'line',
    data: {
        labels: $labelsVentas,
        datasets: [{
            label: 'Bs. en ventas',
            data: $dataVentas,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13,110,253,0.1)',
            fill: true, tension: 0.4
        }]
    },
    options: {responsive:true, plugins:{legend:{display:false}}}
});

// Chart top productos
new Chart(document.getElementById('chartTopProd'), {
    type: 'bar',
    data: {
        labels: $labelsTopProd,
        datasets: [{
            label: 'Unidades vendidas',
            data: $dataTopProd,
            backgroundColor: colores
        }]
    },
    options: {responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}}}
});

// Chart categorías
new Chart(document.getElementById('chartCateg'), {
    type: 'doughnut',
    data: {
        labels: $labelsCateg,
        datasets: [{data: $dataCateg, backgroundColor: colores}]
    },
    options: {responsive:true}
});
JS;
?>

<!-- Filtro de fechas -->
<form class="bg-white rounded-3 shadow-sm p-3 mb-4 d-flex gap-3 align-items-end flex-wrap" method="GET">
    <div>
        <label class="form-label fw-medium mb-1">Desde</label>
        <input type="date" name="desde" class="form-control form-control-sm" value="<?= $desde ?>">
    </div>
    <div>
        <label class="form-label fw-medium mb-1">Hasta</label>
        <input type="date" name="hasta" class="form-control form-control-sm" value="<?= $hasta ?>">
    </div>
    <button class="btn btn-primary btn-sm rounded-pill px-3 mb-0">
        <i class="bi bi-funnel me-1"></i>Filtrar
    </button>
</form>

<!-- KPIs -->
<div class="row g-3 mb-4">
    <?php
    $kpis = [
        ['label' => 'Ingresos Totales', 'val' => '$' . number_format($resumen['ingresos_totales'] ?? 0, 2), 'icon' => 'cash-coin', 'color' => 'success'],
        ['label' => 'Pedidos Totales', 'val' => $resumen['total_pedidos'] ?? 0, 'icon' => 'bag-check', 'color' => 'primary'],
        ['label' => 'Clientes Activos', 'val' => $resumen['clientes_activos'] ?? 0, 'icon' => 'people', 'color' => 'info'],
        ['label' => 'Cancelados', 'val' => $resumen['cancelados'] ?? 0, 'icon' => 'x-circle', 'color' => 'danger'],
    ];
    foreach ($kpis as $k):
    ?>
        <div class="col-6 col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 border-start border-4 border-<?= $k['color'] ?>">
                <div class="small text-muted"><?= $k['label'] ?></div>
                <div class="fs-4 fw-bold text-<?= $k['color'] ?>"><?= $k['val'] ?></div>
                <i class="bi bi-<?= $k['icon'] ?> text-<?= $k['color'] ?> opacity-25" style="font-size:2rem;position:absolute;right:18px;margin-top:-40px"></i>
            </div>
        </div>
    <?php endforeach ?>
</div>

<!-- Gráficos principales -->
<div class="row g-4 mb-4">
    <div class="col-md-8">
        <div class="bg-white rounded-3 shadow-sm p-3">
            <h6 class="fw-bold mb-3">Ventas diarias en el período</h6>
            <canvas id="chartVentas" height="100"></canvas>
        </div>
    </div>
    <div class="col-md-4">
        <div class="bg-white rounded-3 shadow-sm p-3">
            <h6 class="fw-bold mb-3">Ventas por Categoría</h6>
            <canvas id="chartCateg" height="180"></canvas>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="bg-white rounded-3 shadow-sm p-3">
            <h6 class="fw-bold mb-3">Top 5 Productos más Vendidos</h6>
            <canvas id="chartTopProd" height="160"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div class="bg-white rounded-3 shadow-sm p-3">
            <h6 class="fw-bold mb-3">Top Productos — Detalle</h6>
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Producto</th>
                        <th>Uds.</th>
                        <th>Ingresos</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1;
                    foreach ($topProductos as $tp): ?>
                        <tr>
                            <td><span class="badge bg-primary rounded-pill"><?= $i++ ?></span></td>
                            <td><?= htmlspecialchars($tp['nombre']) ?></td>
                            <td><?= $tp['unidades'] ?></td>
                            <td class="fw-bold text-success">$<?= number_format($tp['ingresos'], 2) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>