<?php
$pageTitle    = 'Clientes — Admin APEX TECH';
$paginaActiva = 'clientes';
require_once __DIR__ . '/../includes/admin_header.php';
$db = getDB();

$clientes = $db->query("
    SELECT c.*, u.nombre, u.apellido, u.email, u.activo,
           COUNT(DISTINCT p.pedido_id)   AS num_pedidos,
           COALESCE(SUM(p.total), 0)     AS total_compras
    FROM clientes c
    JOIN usuarios u ON u.usuario_id = c.usuario_id
    LEFT JOIN pedidos p ON p.usuario_id = u.usuario_id AND p.estado != 'cancelado'
    GROUP BY c.cliente_id
    ORDER BY total_compras DESC
")->fetchAll();
?>

<h5 class="fw-bold mb-4"><i class="bi bi-people text-primary me-2"></i>Clientes (<?= count($clientes) ?>)</h5>

<div class="bg-white rounded-3 shadow-sm overflow-hidden">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Cliente</th>
                <th>Tipo</th>
                <th>Email</th>
                <th>Teléfono</th>
                <th>Pedidos</th>
                <th>Total Compras</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($clientes as $c): ?>
                <tr>
                    <td class="text-muted"><?= $c['cliente_id'] ?></td>
                    <td>
                        <div class="fw-medium"><?= htmlspecialchars($c['nombre'] . ' ' . $c['apellido']) ?></div>
                        <?php if ($c['tipo_cliente'] === 'juridico'): ?>
                            <small class="text-muted"><?= htmlspecialchars($c['razon_social'] ?? '') ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= $c['tipo_cliente'] === 'juridico' ? 'bg-info text-dark' : 'bg-secondary' ?>">
                            <?= $c['tipo_cliente'] === 'juridico' ? 'Jurídico' : 'Natural' ?>
                        </span>
                    </td>
                    <td class="text-muted small"><?= htmlspecialchars($c['email']) ?></td>
                    <td class="text-muted small"><?= htmlspecialchars($c['telefono'] ?? '-') ?></td>
                    <td class="text-center fw-bold"><?= $c['num_pedidos'] ?></td>
                    <td class="fw-bold text-primary">Bs. <?= number_format($c['total_compras'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>