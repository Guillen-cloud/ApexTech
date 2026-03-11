<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
requiereAdmin();

$pageTitle    = 'Marcas — Admin APEX TECH';
$paginaActiva = 'marcas';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    if ($nombre) $db->prepare("INSERT INTO marcas (nombre) VALUES (?)")->execute([$nombre]);
    header('Location: marcas.php');
    exit;
}
if (isset($_GET['eliminar'])) {
    $db->prepare("UPDATE marcas SET activo=0 WHERE marca_id=?")->execute([(int)$_GET['eliminar']]);
    header('Location: marcas.php');
    exit;
}

$marcas = $db->query("SELECT m.*, COUNT(p.producto_id) AS num_productos
    FROM marcas m LEFT JOIN productos p ON p.marca_id=m.marca_id AND p.activo=1
    WHERE m.activo=1 GROUP BY m.marca_id ORDER BY m.nombre")->fetchAll();

require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-award text-primary me-2"></i>Marcas</h5>
    <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalMarca">
        <i class="bi bi-plus-lg me-1"></i>Nueva Marca
    </button>
</div>

<div class="row g-3">
    <?php foreach ($marcas as $m): ?>
        <div class="col-md-3">
            <div class="bg-white rounded-3 shadow-sm p-3 text-center">
                <div class="fw-bold mb-1"><?= htmlspecialchars($m['nombre']) ?></div>
                <div class="text-muted small mb-2"><?= $m['num_productos'] ?> productos</div>
                <a href="marcas.php?eliminar=<?= $m['marca_id'] ?>"
                    class="btn btn-sm btn-outline-danger rounded-pill"
                    data-confirm="¿Eliminar marca?">
                    <i class="bi bi-trash"></i>
                </a>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="modal fade" id="modalMarca" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Nueva Marca</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-medium">Nombre de la marca *</label>
                    <input type="text" name="nombre" class="form-control" required placeholder="Ej: Samsung, Apple...">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>