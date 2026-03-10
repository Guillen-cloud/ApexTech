<?php
$pageTitle    = 'Dashboard — Admin APEX TECH';
$paginaActiva = 'dashboard';
require_once __DIR__ . '/includes/admin_header.php';

$db = getDB();

// ── Estadísticas ───────────────────────────────────────────
$totalVentasHoy = $db->query("
    SELECT COALESCE(SUM(total),0) FROM pedidos
    WHERE DATE(fecha_pedido) = CURDATE() AND estado != 'cancelado'
")->fetchColumn();

$pedidosPendientes = $db->query("
    SELECT COUNT(*) FROM pedidos WHERE estado = 'pendiente'
")->fetchColumn();

$totalClientes = $db->query("SELECT COUNT(*) FROM clientes")->fetchColumn();

$productosBajoStock = $db->query("
    SELECT COUNT(*) FROM inventario WHERE stock_actual <= stock_minimo AND stock_actual > 0
")->fetchColumn();

$productosAgotados = $db->query("
    SELECT COUNT(*) FROM inventario WHERE stock_actual = 0
")->fetchColumn();

$ventasMes = $db->query("
    SELECT COALESCE(SUM(total),0) FROM pedidos
    WHERE MONTH(fecha_pedido)=MONTH(CURDATE())
      AND YEAR(fecha_pedido)=YEAR(CURDATE())
      AND estado != 'cancelado'
")->fetchColumn();

// ── Últimos pedidos ────────────────────────────────────────
$ultimosPedidos = $db->query("
    SELECT p.pedido_id, p.total, p.estado, p.fecha_pedido,
           u.nombre, u.apellido
    FROM pedidos p
    JOIN usuarios u ON u.usuario_id = p.usuario_id
    ORDER BY p.fecha_pedido DESC LIMIT 6
")->fetchAll();

// ── Productos con stock bajo ───────────────────────────────
$stockBajo = $db->query("
    SELECT pr.nombre, v.sku, v.color, v.capacidad, i.stock_actual, i.stock_minimo
    FROM inventario i
    JOIN variantes v ON v.variante_id = i.variante_id
    JOIN productos pr ON pr.producto_id = v.producto_id
    WHERE i.stock_actual <= i.stock_minimo
    ORDER BY i.stock_actual ASC LIMIT 5
")->fetchAll();

// ── Ventas últimos 7 días (para gráfico) ───────────────────
$ventasSemana = $db->query("
    SELECT DATE(fecha_pedido) AS dia, COALESCE(SUM(total),0) AS total
    FROM pedidos
    WHERE fecha_pedido >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
      AND estado != 'cancelado'
    GROUP BY dia ORDER BY dia
")->fetchAll();

$labels = [];
$valores = [];
for ($i = 6; $i >= 0; $i--) {
    $fecha = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('d/m', strtotime($fecha));
    $found = array_filter($ventasSemana, fn($v) => $v['dia'] === $fecha);
    $valores[] = $found ? (float)array_values($found)[0]['total'] : 0;
}
?>

<!-- ═══ STATS ════════════════════════════════════════════════ -->
<div class="row g-3 mb-4">

    <div class="col-md-3">
        <div class="stat-card shadow-sm">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-medium text-uppercase">Ventas Hoy</div>
                    <div class="fw-bold fs-4 mt-1">Bs. <?= number_format($totalVentasHoy, 2) ?></div>
                </div>
                <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                    <i class="bi bi-graph-up"></i>
                </div>
            </div>
            <small class="text-muted">Mes: $<?= number_format($ventasMes, 2) ?></small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card shadow-sm">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-medium text-uppercase">Pedidos Pendientes</div>
                    <div class="fw-bold fs-4 mt-1 text-warning"><?= $pedidosPendientes ?></div>
                </div>
                <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                    <i class="bi bi-bag-clock"></i>
                </div>
            </div>
            <a href="/ApexTech/admin/pedidos/lista.php?estado=pendiente" class="small text-warning text-decoration-none">
                Ver pendientes →
            </a>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card shadow-sm">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-medium text-uppercase">Clientes</div>
                    <div class="fw-bold fs-4 mt-1 text-success"><?= $totalClientes ?></div>
                </div>
                <div class="stat-icon bg-success bg-opacity-10 text-success">
                    <i class="bi bi-people"></i>
                </div>
            </div>
            <small class="text-muted">Registrados en el sistema</small>
        </div>
    </div>

    <div class="col-md-3">
        <div class="stat-card shadow-sm">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-medium text-uppercase">Stock Crítico</div>
                    <div class="fw-bold fs-4 mt-1 text-danger"><?= $productosBajoStock + $productosAgotados ?></div>
                </div>
                <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
            </div>
            <small class="text-danger">
                <?= $productosAgotados ?> agotados · <?= $productosBajoStock ?> bajo mínimo
            </small>
        </div>
    </div>
</div>

<!-- ═══ GRÁFICO + STOCK BAJO ════════════════════════════════ -->
<div class="row g-3 mb-4">

    <!-- Gráfico ventas -->
    <div class="col-lg-7">
        <div class="bg-white rounded-3 shadow-sm p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart text-primary me-1"></i>Ventas — Últimos 7 días</h6>
            <canvas id="chartVentas" height="160"></canvas>
        </div>
    </div>

    <!-- Stock bajo -->
    <div class="col-lg-5">
        <div class="bg-white rounded-3 shadow-sm p-4 h-100">
            <div class="d-flex justify-content-between mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-exclamation-triangle text-danger me-1"></i>Stock Crítico</h6>
                <a href="/ApexTech/admin/inventario/stock.php" class="small text-primary">Ver todo →</a>
            </div>
            <?php if (empty($stockBajo)): ?>
                <p class="text-muted small text-center py-3">
                    <i class="bi bi-check-circle-fill text-success fs-3 d-block mb-2"></i>
                    Todo el stock está bien
                </p>
            <?php else: ?>
                <?php foreach ($stockBajo as $s): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                        <div>
                            <div class="small fw-medium"><?= htmlspecialchars($s['nombre']) ?></div>
                            <div class="text-muted" style="font-size:.75rem;"><?= htmlspecialchars($s['sku']) ?></div>
                        </div>
                        <span class="badge <?= $s['stock_actual'] == 0 ? 'bg-danger' : 'bg-warning text-dark' ?>">
                            <?= $s['stock_actual'] == 0 ? 'Agotado' : $s['stock_actual'] . ' uds' ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ═══ ÚLTIMOS PEDIDOS ══════════════════════════════════════ -->
<div class="bg-white rounded-3 shadow-sm p-4">
    <div class="d-flex justify-content-between mb-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-bag text-primary me-1"></i>Últimos Pedidos</h6>
        <a href="/ApexTech/admin/pedidos/lista.php" class="small text-primary">Ver todos →</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Cliente</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ultimosPedidos as $p): ?>
                    <tr>
                        <td class="fw-bold">#<?= str_pad($p['pedido_id'], 5, '0', STR_PAD_LEFT) ?></td>
                        <td><?= htmlspecialchars($p['nombre'] . ' ' . $p['apellido']) ?></td>
                        <td class="fw-bold text-primary">Bs. <?= number_format($p['total'], 2) ?></td>
                        <td>
                            <span class="badge badge-estado-<?= $p['estado'] ?> rounded-pill px-3">
                                <?= ucfirst($p['estado']) ?>
                            </span>
                        </td>
                        <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($p['fecha_pedido'])) ?></td>
                        <td>
                            <a href="/ApexTech/admin/pedidos/ver.php?id=<?= $p['pedido_id'] ?>"
                                class="btn btn-sm btn-outline-primary rounded-pill">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$extraJs = '<script>
const ctx = document.getElementById("chartVentas");
new Chart(ctx, {
    type: "bar",
    data: {
        labels: ' . json_encode($labels) . ',
        datasets: [{
            label: "Ventas (USD)",
            data: ' . json_encode($valores) . ',
            backgroundColor: "rgba(13,110,253,0.7)",
            borderRadius: 8,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { callback: v => "Bs. " + v } } }
    }
});
</script>';
include __DIR__ . '/includes/admin_footer.php';
?>