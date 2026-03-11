<?php
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../config/db.php';
requiereAdmin();

$pageTitle    = 'Editar Producto — Admin APEX TECH';
$paginaActiva = 'productos';
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: productos.php');
    exit;
}

$prod = $db->prepare("SELECT * FROM productos WHERE producto_id=?");
$prod->execute([$id]);
$prod = $prod->fetch();
if (!$prod) {
    header('Location: productos.php');
    exit;
}

// Guardar cambios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $imagen = $prod['imagen_url'];
    if (!empty($_FILES['imagen']['name'])) {
        $ext     = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed)) {
            $nombre = 'prod_' . uniqid() . '.' . $ext;
            $ruta   = __DIR__ . '/../../assets/img/productos/' . $nombre;
            if (!is_dir(dirname($ruta))) {
                mkdir(dirname($ruta), 0777, true);
            }
            move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta);
            $imagen = 'assets/img/productos/' . $nombre;
        }
    }
    $db->prepare("
        UPDATE productos SET nombre=?, descripcion=?, precio_base=?, categoria_id=?, marca_id=?, imagen_url=?,
                             destacado=?, activo=?
        WHERE producto_id=?
    ")->execute([
        trim($_POST['nombre']),
        trim($_POST['descripcion'] ?? ''),
        (float)$_POST['precio_base'],
        (int)$_POST['categoria_id'],
        !empty($_POST['marca_id']) ? (int)$_POST['marca_id'] : null,
        $imagen,
        isset($_POST['destacado']) ? 1 : 0,
        isset($_POST['activo'])    ? 1 : 0,
        $id
    ]);
    header('Location: productos.php?ok=1');
    exit;
}

$categorias = $db->query("SELECT * FROM categorias WHERE activo=1 ORDER BY nombre")->fetchAll();
$marcas     = $db->query("SELECT * FROM marcas WHERE activo=1 ORDER BY nombre")->fetchAll();

require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="productos.php" class="btn btn-sm btn-outline-secondary rounded-pill"><i class="bi bi-arrow-left"></i></a>
    <h5 class="fw-bold mb-0">Editar Producto</h5>
</div>

<div class="bg-white rounded-3 shadow-sm p-4" style="max-width:760px">
    <form method="POST" enctype="multipart/form-data">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label fw-medium">Nombre *</label>
                <input type="text" name="nombre" class="form-control" required value="<?= htmlspecialchars($prod['nombre']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-medium">Precio Base (Bs.) *</label>
                <input type="number" name="precio_base" class="form-control" step="0.01" min="0" required value="<?= $prod['precio_base'] ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Categoría *</label>
                <select name="categoria_id" class="form-select" required>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= $cat['categoria_id'] ?>" <?= $cat['categoria_id'] == $prod['categoria_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['nombre']) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Marca</label>
                <select name="marca_id" class="form-select">
                    <option value="">Sin marca</option>
                    <?php foreach ($marcas as $m): ?>
                        <option value="<?= $m['marca_id'] ?>" <?= $m['marca_id'] == $prod['marca_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['nombre']) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label fw-medium">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="4"><?= htmlspecialchars($prod['descripcion'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-medium">Imagen principal</label>
                <?php if ($prod['imagen_url']): ?>
                    <div class="mb-2">
                        <img src="<?= htmlspecialchars('/ApexTech/' . $prod['imagen_url']) ?>"
                            alt="" height="80" class="rounded-3 border object-fit-contain">
                    </div>
                <?php endif ?>
                <input type="file" name="imagen" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                <div class="form-text">Deja vacío para mantener la imagen actual.</div>
            </div>
            <div class="col-md-6 d-flex flex-column justify-content-end gap-2">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="destacado" id="destacado" <?= $prod['destacado'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="destacado">Producto destacado</label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="activo" id="activo" <?= $prod['activo'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="activo">Producto activo</label>
                </div>
            </div>
        </div>
        <hr>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary rounded-pill px-5">
                <i class="bi bi-check2-circle me-1"></i>Guardar Cambios
            </button>
            <a href="variantes.php?producto_id=<?= $id ?>" class="btn btn-outline-primary rounded-pill px-4">
                <i class="bi bi-layers me-1"></i>Gestionar Variantes
            </a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>