<?php
$pageTitle    = 'Cupones — Admin APEX TECH';
$paginaActiva = 'cupones';
require_once __DIR__ . '/../includes/admin_header.php';
$db = getDB();

// Guardar nuevo cupón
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
    header('Location: lista.php');
    exit;
}

// Activar/Desactivar
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $db->prepare("UPDATE cupones SET activo = NOT activo WHERE cupon_id=?")->execute([$id]);
    header('Location: lista.php');
    exit;
}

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
                        <?= $c['tipo'] === 'porcentaje' ? $c['valor'] . '%' : '$' . $c['valor'] ?> OFF
                    </td>
                    <td class="small text-muted">
                        <?= date('d/m/Y', strtotime($c['fecha_inicio'])) ?> →
                        <?= date('d/m/Y', strtotime($c['fecha_fin'])) ?>
                    </td>
                    <td class="text-center">
                        <?= $c['usos_actuales'] ?> / <?= $c['usos_maximos'] ?? '∞' ?>
                    </td>
                    <td><span class="badge bg-<?= $estadoLabel[0] ?> <?= $estadoLabel[0] === 'warning' ? 'text-dark' : '' ?>"><?= $estadoLabel[1] ?></span></td>
                    <td>
                        <a href="lista.php?toggle=<?= $c['cupon_id'] ?>"
                            class="btn btn-sm <?= $c['activo'] ? 'btn-outline-danger' : 'btn-outline-success' ?> rounded-pill">
                            <?= $c['activo'] ? '<i class="bi bi-pause"></i> Desactivar' : '<i class="bi bi-play"></i> Activar' ?>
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

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>