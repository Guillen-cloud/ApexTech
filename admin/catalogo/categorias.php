<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
requiereAdmin();

$pageTitle    = 'Categorías — Admin APEX TECH';
$paginaActiva = 'categorias';
$db = getDB();

// Guardar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $desc   = trim($_POST['descripcion'] ?? '');
    if ($nombre) {
        $db->prepare("INSERT INTO categorias (nombre, descripcion) VALUES (?,?)")->execute([$nombre, $desc]);
    }
    header('Location: categorias.php');
    exit;
}

// Eliminar
if (isset($_GET['eliminar'])) {
    $db->prepare("UPDATE categorias SET activo=0 WHERE categoria_id=?")->execute([(int)$_GET['eliminar']]);
    header('Location: categorias.php');
    exit;
}

$categorias = $db->query("SELECT * FROM categorias WHERE activo=1 ORDER BY nombre")->fetchAll();

require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0"><i class="bi bi-tags text-primary me-2"></i>Categorías</h5>
    <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalCat">
        <i class="bi bi-plus-lg me-1"></i>Nueva Categoría
    </button>
</div>

<div class="bg-white rounded-3 shadow-sm">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>Nombre</th>
                <th>Descripción</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categorias as $c): ?>
                <tr>
                    <td class="text-muted"><?= $c['categoria_id'] ?></td>
                    <td class="fw-medium"><?= htmlspecialchars($c['nombre']) ?></td>
                    <td class="text-muted small"><?= htmlspecialchars($c['descripcion'] ?? '-') ?></td>
                    <td>
                        <a href="categorias.php?eliminar=<?= $c['categoria_id'] ?>"
                            class="btn btn-sm btn-outline-danger rounded-pill"
                            data-confirm="¿Eliminar categoría?">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal -->
<div class="modal fade" id="modalCat" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Nueva Categoría</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Nombre *</label>
                        <input type="text" name="nombre" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Descripción</label>
                        <textarea name="descripcion" class="form-control" rows="2"></textarea>
                    </div>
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