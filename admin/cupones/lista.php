<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
requiereAdmin();
$db = getDB();

// Guardar nuevo cupón — redirect antes de HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $db->prepare("
        INSERT INTO cupones (codigo, tipo, valor, fecha_inicio, fecha_fin, usos_maximos)
        VALUES (?,?,?,?,?,?)
    ");
    $stmt->execute([
        strtoupper(trim($_POST['codigo'])),
        $_POST['tipo'],
        (float)$_POST['valor'],
        $_POST['fecha_inicio'],
        $_POST['fecha_fin'],
        !empty($_POST['usos_maximos']) ? (int)$_POST['usos_maximos'] : null,
    ]);
    header('Location: lista.php?ok=1');
    exit;
}

// Activar/Desactivar — redirect antes de HTML
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $db->prepare("UPDATE cupones SET activo = NOT activo WHERE cupon_id=?")->execute([$id]);
    header('Location: lista.php');
    exit;
}

// Eliminar cupón
if (isset($_GET['eliminar'])) {
    $id = (int)$_GET['eliminar'];
    $db->prepare("DELETE FROM cupones WHERE cupon_id=?")->execute([$id]);
    header('Location: lista.php');
    exit;
}

$pageTitle    = 'Cupones — Admin APEX TECH';
$paginaActiva = 'cupones';
require_once __DIR__ . '/../includes/admin_header.php';

$cupones = $db->query("SELECT * FROM cupones ORDER BY cupon_id DESC")->fetchAll();
$hoy = date('Y-m-d');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-tag text-primary me-2"></i>Cupones (<?= count($cupones) ?>)</h5>
    <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalCupon">
        <i class="bi bi-plus-lg me-1"></i>Nuevo Cupón
    </button>
</div>

<div class="bg-white rounded-3 shadow-sm overflow-hidden">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Código</th>
                <th>Tipo</th>
                <th>Valor</th>
                <th>Vigencia</th>
                <th>Usos</th>
                <th>Estado</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cupones as $c):
                $vencido   = $c['fecha_fin'] < $hoy;
                $agotado   = $c['usos_maximos'] && $c['usos_actuales'] >= $c['usos_maximos'];
                $estadoLabel = !$c['activo'] ? ['secondary', 'Inactivo'] : ($vencido ? ['danger', 'Vencido'] : ($agotado ? ['warning', 'Agotado'] : ['success', 'Activo']));
            ?>
                <tr>
                    <td><code class="fw-bold fs-6"><?= htmlspecialchars($c['codigo']) ?></code></td>
                    <td><span class="badge bg-info text-dark"><?= ucfirst($c['tipo']) ?></span></td>
                    <td class="fw-bold text-success">
                        <?= $c['tipo'] === 'porcentaje' ? $c['valor'] . '%' : 'Bs. ' . number_format($c['valor'], 2) ?> OFF
                    </td>
                    <td class="small text-muted">
                        <?= date('d/m/Y', strtotime($c['fecha_inicio'])) ?> →
                        <?= date('d/m/Y', strtotime($c['fecha_fin'])) ?>
                    </td>
                    <td class="text-center">
                        <?= $c['usos_actuales'] ?> / <?= $c['usos_maximos'] ?? '∞' ?>
                    </td>
                    <td><span class="badge bg-<?= $estadoLabel[0] ?> <?= $estadoLabel[0] === 'warning' ? 'text-dark' : '' ?>"><?= $estadoLabel[1] ?></span></td>
                    <td class="d-flex gap-1">
                        <a href="lista.php?toggle=<?= $c['cupon_id'] ?>"
                            class="btn btn-sm <?= $c['activo'] ? 'btn-outline-warning' : 'btn-outline-success' ?> rounded-pill btn-sweet"
                            data-msg="<?= $c['activo'] ? '¿Desactivar el cupón ' . htmlspecialchars($c['codigo']) . '?' : '¿Activar el cupón ' . htmlspecialchars($c['codigo']) . '?' ?>"
                            data-icon="<?= $c['activo'] ? 'warning' : 'question' ?>">
                            <?= $c['activo'] ? '<i class="bi bi-pause-fill"></i> Desactivar' : '<i class="bi bi-play-fill"></i> Activar' ?>
                        </a>
                        <a href="lista.php?eliminar=<?= $c['cupon_id'] ?>"
                            class="btn btn-sm btn-outline-danger rounded-pill btn-sweet"
                            data-msg="¿Eliminar el cupón <?= htmlspecialchars($c['codigo']) ?>? Esta acción no se puede deshacer."
                            data-icon="error">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal Nuevo Cupón -->
<div class="modal fade" id="modalCupon" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-tag text-primary me-1"></i>Nuevo Cupón</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Código *</label>
                            <input type="text" name="codigo" class="form-control text-uppercase" required placeholder="Ej: APEX20">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Tipo *</label>
                            <select name="tipo" class="form-select" required>
                                <option value="porcentaje">Porcentaje %</option>
                                <option value="monto">Monto $</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-medium">Valor *</label>
                            <input type="number" name="valor" class="form-control" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Fecha inicio *</label>
                            <input type="date" name="fecha_inicio" class="form-control" required value="<?= $hoy ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Fecha fin *</label>
                            <input type="date" name="fecha_fin" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-medium">Usos máximos (vacío = ilimitado)</label>
                            <input type="number" name="usos_maximos" class="form-control" min="1" placeholder="Ilimitado">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Crear Cupón</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Toast de éxito al crear cupón
$extraJs = '';
if (isset($_GET['ok'])) {
    $extraJs = "Swal.fire({toast:true,position:'top-end',icon:'success',title:'Cupón creado correctamente',showConfirmButton:false,timer:2500,timerProgressBar:true});";
}
$extraJs .= "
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
            confirmButtonColor: icon === 'error' ? '#dc3545' : '#0d6efd',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, continuar',
            cancelButtonText: 'Cancelar'
        }).then(r => { if (r.isConfirmed) window.location.href = url; });
    });
});
";
?>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>