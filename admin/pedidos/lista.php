<?php
$pageTitle    = 'Pedidos — Admin APEX TECH';
$paginaActiva = 'pedidos';
require_once __DIR__ . '/../includes/admin_header.php';
$db = getDB();

// Cambiar estado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pedido_id'])) {
    $db->prepare("UPDATE pedidos SET estado=? WHERE pedido_id=?")->execute([$_POST['estado'], (int)$_POST['pedido_id']]);
    header('Location: lista.php');
    exit;
}

$filtroEstado = $_GET['estado'] ?? '';
$where  = '1=1';
$params = [];
if ($filtroEstado) {
    $where .= ' AND p.estado=?';
    $params[] = $filtroEstado;
}

$stmt = $db->prepare("
    SELECT p.*, u.nombre, u.apellido, u.email,
           COUNT(dp.detalle_id) AS num_items
    FROM pedidos p
    JOIN usuarios u ON u.usuario_id = p.usuario_id
    LEFT JOIN detalle_pedido dp ON dp.pedido_id = p.pedido_id
    WHERE $where
    GROUP BY p.pedido_id
    ORDER BY p.fecha_pedido DESC
");
$stmt->execute($params);
$pedidos = $stmt->fetchAll();

$estados = ['pendiente', 'confirmado', 'enviado', 'entregado', 'cancelado'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-bag text-primary me-2"></i>Pedidos (<?= count($pedidos) ?>)</h5>
    <div class="d-flex gap-2">
        <a href="lista.php" class="btn btn-sm <?= !$filtroEstado ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill">Todos</a>
        <?php foreach ($estados as $e): ?>
            <a href="lista.php?estado=<?= $e ?>"
                class="btn btn-sm rounded-pill
               <?= $filtroEstado === $e ? 'btn-dark' : 'btn-outline-secondary' ?>">
                <?= ucfirst($e) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="bg-white rounded-3 shadow-sm overflow-hidden">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>#Pedido</th>
                <th>Cliente</th>
                <th>Items</th>
                <th>Total</th>
                <th>Estado</th>
                <th>Fecha</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pedidos as $p): ?>
                <tr>
                    <td class="fw-bold">#<?= str_pad($p['pedido_id'], 5, '0', STR_PAD_LEFT) ?></td>
                    <td>
                        <div class="fw-medium"><?= htmlspecialchars($p['nombre'] . ' ' . $p['apellido']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($p['email']) ?></small>
                    </td>
                    <td class="text-center"><?= $p['num_items'] ?></td>
                    <td class="fw-bold text-primary">$<?= number_format($p['total'], 2) ?></td>
                    <td>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="pedido_id" value="<?= $p['pedido_id'] ?>">
                            <select name="estado" onchange="this.form.submit()"
                                class="form-select form-select-sm border-0 px-2"
                                style="font-size:.82rem;background:transparent;">
                                <?php foreach ($estados as $e): ?>
                                    <option value="<?= $e ?>" <?= $p['estado'] === $e ? 'selected' : '' ?>>
                                        <?= ucfirst($e) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($p['fecha_pedido'])) ?></td>
                    <td>
                        <a href="ver.php?id=<?= $p['pedido_id'] ?>"
                            class="btn btn-sm btn-outline-primary rounded-pill">
                            <i class="bi bi-eye"></i> Ver
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($pedidos)): ?>
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">No hay pedidos</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>