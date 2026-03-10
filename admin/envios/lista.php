<?php
$pageTitle    = 'Envíos — Admin APEX TECH';
$paginaActiva = 'envios';
require_once __DIR__ . '/../includes/admin_header.php';
$db = getDB();

// Crear envío
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_envio'])) {
    $db->prepare("
        INSERT INTO envios (pedido_id, empresa_envio, numero_tracking, fecha_envio, fecha_entrega_estimada, estado)
        VALUES (?,?,?,?,?,'en_camino')
    ")->execute([
        (int)$_POST['pedido_id'],
        trim($_POST['empresa_envio'] ?? ''),
        trim($_POST['numero_tracking'] ?? ''),
        $_POST['fecha_envio'],
        !empty($_POST['fecha_entrega_estimada']) ? $_POST['fecha_entrega_estimada'] : null,
    ]);
    header('Location: lista.php');
    exit;
}

// Actualizar estado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_estado'])) {
    $db->prepare("UPDATE envios SET estado=? WHERE envio_id=?")->execute(
        [$_POST['nuevo_estado'], (int)$_POST['envio_id']]
    );
    header('Location: lista.php');
    exit;
}

$envios = $db->query("
    SELECT e.*, pe.numero_pedido, CONCAT(u.nombre,' ',u.apellido) AS cliente
    FROM envios e
    JOIN pedidos pe ON e.pedido_id = pe.pedido_id
    JOIN usuarios u ON pe.usuario_id = u.usuario_id
    ORDER BY e.envio_id DESC
")->fetchAll();

// Pedidos sin envío
$sinEnvio = $db->query("
    SELECT pe.pedido_id, pe.numero_pedido, CONCAT(u.nombre,' ',u.apellido) AS cliente
    FROM pedidos pe
    LEFT JOIN envios e ON pe.pedido_id = e.pedido_id
    JOIN usuarios u ON pe.usuario_id = u.usuario_id
    WHERE e.envio_id IS NULL AND pe.estado NOT IN ('cancelado','entregado')
    ORDER BY pe.fecha_pedido DESC
")->fetchAll();

$badges = ['preparando' => 'secondary', 'en_camino' => 'info', 'entregado' => 'success', 'devuelto' => 'danger'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-truck text-primary me-2"></i>Envíos (<?= count($envios) ?>)</h5>
    <?php if ($sinEnvio): ?>
        <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalEnvio">
            <i class="bi bi-plus-lg me-1"></i>Registrar Envío
        </button>
    <?php endif; ?>
</div>

<div class="bg-white rounded-3 shadow-sm overflow-hidden">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>#Pedido</th>
                <th>Cliente</th>
                <th>Empresa</th>
                <th>Tracking</th>
                <th>Fecha Envío</th>
                <th>Est. Entrega</th>
                <th>Estado</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($envios as $e): ?>
                <tr>
                    <td><a href="../pedidos/ver.php?id=<?= $e['pedido_id'] ?>" class="fw-bold text-primary text-decoration-none">
                            <?= htmlspecialchars($e['numero_pedido']) ?>
                        </a></td>
                    <td><?= htmlspecialchars($e['cliente']) ?></td>
                    <td><?= htmlspecialchars($e['empresa_envio'] ?? '—') ?></td>
                    <td><code><?= htmlspecialchars($e['numero_tracking'] ?? '—') ?></code></td>
                    <td class="small"><?= $e['fecha_envio'] ? date('d/m/Y', strtotime($e['fecha_envio'])) : '—' ?></td>
                    <td class="small"><?= $e['fecha_entrega_estimada'] ? date('d/m/Y', strtotime($e['fecha_entrega_estimada'])) : '—' ?></td>
                    <td>
                        <span class="badge bg-<?= $badges[$e['estado']] ?? 'secondary' ?>">
                            <?= ucfirst(str_replace('_', ' ', $e['estado'])) ?>
                        </span>
                    </td>
                    <td>
                        <form method="POST" class="d-flex gap-1">
                            <input type="hidden" name="envio_id" value="<?= $e['envio_id'] ?>">
                            <select name="nuevo_estado" class="form-select form-select-sm" style="min-width:130px">
                                <?php foreach (array_keys($badges) as $st): ?>
                                    <option value="<?= $st ?>" <?= $e['estado'] === $st ? 'selected' : '' ?>>
                                        <?= ucfirst(str_replace('_', ' ', $st)) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                            <button name="actualizar_estado" class="btn btn-sm btn-outline-primary rounded-pill px-2">
                                <i class="bi bi-check2"></i>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal Crear Envío -->
<?php if ($sinEnvio): ?>
    <div class="modal fade" id="modalEnvio" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-truck text-primary me-1"></i>Registrar Envío</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-12">
                            <label class="form-label fw-medium">Pedido *</label>
                            <select name="pedido_id" class="form-select" required>
                                <?php foreach ($sinEnvio as $p): ?>
                                    <option value="<?= $p['pedido_id'] ?>">
                                        <?= htmlspecialchars($p['numero_pedido']) ?> — <?= htmlspecialchars($p['cliente']) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Empresa de envío</label>
                            <input type="text" name="empresa_envio" class="form-control" placeholder="DHL, FedEx...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Nro. Tracking</label>
                            <input type="text" name="numero_tracking" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Fecha envío *</label>
                            <input type="date" name="fecha_envio" class="form-control" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Entrega estimada</label>
                            <input type="date" name="fecha_entrega_estimada" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" name="crear_envio" class="btn btn-primary rounded-pill px-4">Registrar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>