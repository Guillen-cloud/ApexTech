<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
requiereAdmin();
$db = getDB();

// Cambiar estado de pago — redirect antes de emitir cualquier HTML
if (isset($_GET['estado'], $_GET['id'])) {
    $allowed = ['pendiente', 'verificado', 'rechazado'];
    $est = $_GET['estado'];
    if (in_array($est, $allowed)) {
        $db->prepare("UPDATE pagos SET estado=?, fecha_verificacion=NOW() WHERE pago_id=?")->execute([$est, (int)$_GET['id']]);
    }
    header('Location: lista.php');
    exit;
}

$pageTitle    = 'Pagos — Admin APEX TECH';
$paginaActiva = 'pagos';
require_once __DIR__ . '/../includes/admin_header.php';

$filtro = $_GET['estado'] ?? '';
$where  = $filtro ? "WHERE pa.estado='" . htmlspecialchars($filtro) . "'" : '';

$pagos = $db->query("
    SELECT pa.*, pe.numero_pedido, CONCAT(u.nombre,' ',u.apellido) AS cliente,
           pe.total
    FROM pagos pa
    JOIN pedidos pe ON pa.pedido_id = pe.pedido_id
    JOIN usuarios u ON pe.usuario_id = u.usuario_id
    $where
    ORDER BY pa.pago_id DESC
")->fetchAll();

$estados = ['pendiente', 'verificado', 'rechazado'];
$badges  = ['pendiente' => 'warning', 'verificado' => 'success', 'rechazado' => 'danger'];
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h5 class="fw-bold mb-0"><i class="bi bi-credit-card text-primary me-2"></i>Pagos (<?= count($pagos) ?>)</h5>
    <div>
        <?php foreach (['' => 'Todos'] + array_combine($estados, $estados) as $k => $v): ?>
            <a href="lista.php<?= $k ? '?estado=' . $k : '' ?>"
                class="btn btn-sm <?= $filtro === $k ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill me-1">
                <?= ucfirst($v) ?>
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
                <th>Método</th>
                <th>Total</th>
                <th>Estado</th>
                <th>Verificado</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pagos as $p): ?>
                <tr>
                    <td>
                        <a href="../pedidos/ver.php?id=<?= $p['pedido_id'] ?>" class="fw-bold text-primary text-decoration-none">
                            <?= htmlspecialchars($p['numero_pedido']) ?>
                        </a>
                    </td>
                    <td><?= htmlspecialchars($p['cliente']) ?></td>
                    <td class="text-capitalize"><?= htmlspecialchars($p['metodo']) ?></td>
                    <td class="fw-bold">Bs. <?= number_format($p['total'], 2) ?></td>
                    <td>
                        <span class="badge bg-<?= $badges[$p['estado']] ?> <?= $p['estado'] === 'pendiente' ? 'text-dark' : '' ?>">
                            <?= ucfirst($p['estado']) ?>
                        </span>
                    </td>
                    <td class="small text-muted">
                        <?= $p['fecha_verificacion'] ? date('d/m/Y H:i', strtotime($p['fecha_verificacion'])) : '—' ?>
                    </td>
                    <td>
                        <?php if ($p['estado'] === 'pendiente'): ?>
                            <a href="lista.php?id=<?= $p['pago_id'] ?>&estado=verificado"
                                class="btn btn-sm btn-success rounded-pill btn-sweet"
                                data-msg="¿Verificar el pago del pedido <?= htmlspecialchars($p['numero_pedido']) ?>?"
                                data-icon="success">
                                <i class="bi bi-check2"></i> Verificar
                            </a>
                            <a href="lista.php?id=<?= $p['pago_id'] ?>&estado=rechazado"
                                class="btn btn-sm btn-outline-danger rounded-pill btn-sweet"
                                data-msg="¿Rechazar el pago del pedido <?= htmlspecialchars($p['numero_pedido']) ?>?"
                                data-icon="warning">
                                <i class="bi bi-x-lg"></i> Rechazar
                            </a>
                        <?php elseif ($p['estado'] === 'verificado'): ?>
                            <a href="lista.php?id=<?= $p['pago_id'] ?>&estado=rechazado"
                                class="btn btn-sm btn-outline-danger rounded-pill btn-sweet"
                                data-msg="¿Rechazar este pago ya verificado del pedido <?= htmlspecialchars($p['numero_pedido']) ?>?"
                                data-icon="warning">
                                <i class="bi bi-x-lg"></i> Rechazar
                            </a>
                        <?php else: ?>
                            <span class="text-muted small">Sin acción</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
$extraJs = "
document.querySelectorAll('.btn-sweet').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        const url = this.href;
        const icon = this.dataset.icon || 'warning';
        Swal.fire({
            title: '¿Estás seguro?',
            text: this.dataset.msg,
            icon: icon,
            showCancelButton: true,
            confirmButtonColor: icon === 'success' ? '#198754' : '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, continuar',
            cancelButtonText: 'Cancelar'
        }).then(r => { if (r.isConfirmed) window.location.href = url; });
    });
});
";
?>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>