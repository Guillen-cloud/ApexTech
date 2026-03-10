<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/session.php';
requiereLogin();
$db  = getDB();
$uid = $_SESSION['usuario_id'];
$msg = '';

// Cargar datos del usuario al inicio (necesario para cliente_id)
$userQ = $db->prepare("
    SELECT u.*, c.cliente_id, c.telefono, c.nit, c.tipo_cliente
    FROM usuarios u LEFT JOIN clientes c ON u.usuario_id=c.usuario_id
    WHERE u.usuario_id=?
");
$userQ->execute([$uid]);
$user = $userQ->fetch();
$clienteId = $user['cliente_id'] ?? null;

// Cambiar contraseña
if (isset($_POST['accion']) && $_POST['accion'] === 'cambiar_pass') {
    $actual = $db->prepare("SELECT password_hash FROM usuarios WHERE usuario_id=?");
    $actual->execute([$uid]);
    $hash = $actual->fetchColumn();
    if (!password_verify($_POST['pass_actual'], $hash)) {
        $msg = '<div class="alert alert-danger">Contraseña actual incorrecta.</div>';
    } elseif ($_POST['pass_nueva'] !== $_POST['pass_confirmar']) {
        $msg = '<div class="alert alert-danger">Las contraseñas nuevas no coinciden.</div>';
    } else {
        $db->prepare("UPDATE usuarios SET password_hash=? WHERE usuario_id=?")
            ->execute([password_hash($_POST['pass_nueva'], PASSWORD_DEFAULT), $uid]);
        $msg = '<div class="alert alert-success">Contraseña actualizada correctamente.</div>';
    }
}

// Actualizar perfil
if (isset($_POST['accion']) && $_POST['accion'] === 'actualizar_perfil') {
    $db->prepare("UPDATE usuarios SET nombre=?, apellido=?, email=? WHERE usuario_id=?")
        ->execute([trim($_POST['nombre']), trim($_POST['apellido']), trim($_POST['email']), $uid]);
    $db->prepare("UPDATE clientes SET telefono=?, nit=? WHERE usuario_id=?")
        ->execute([trim($_POST['telefono']), trim($_POST['nit']), $uid]);
    $_SESSION['nombre'] = trim($_POST['nombre']);
    $msg = '<div class="alert alert-success">Perfil actualizado.</div>';
    // Refrescar datos
    $userQ->execute([$uid]);
    $user = $userQ->fetch();
}

// Agregar dirección
if (isset($_POST['accion']) && $_POST['accion'] === 'agregar_dir' && $clienteId) {
    $db->prepare("INSERT INTO direcciones (cliente_id, calle, ciudad, departamento, referencia, es_principal)
                  VALUES (?,?,?,?,?,?)")
        ->execute([$clienteId, $_POST['calle'], $_POST['ciudad'], $_POST['departamento'], $_POST['referencia'] ?? '', isset($_POST['es_principal']) ? 1 : 0]);
    $msg = '<div class="alert alert-success">Dirección agregada.</div>';
}

// Eliminar dirección
if (isset($_GET['del_dir']) && $clienteId) {
    $db->prepare("DELETE FROM direcciones WHERE direccion_id=? AND cliente_id=?")->execute([(int)$_GET['del_dir'], $clienteId]);
    header('Location: mi-cuenta.php');
    exit;
}

$dirs = $db->prepare("SELECT * FROM direcciones WHERE cliente_id=? ORDER BY es_principal DESC, direccion_id DESC");
$dirs->execute([$clienteId]);
$direcciones = $dirs->fetchAll();

$pageTitle = 'Mi Cuenta — APEX TECH';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <h3 class="fw-bold mb-4"><i class="bi bi-person-circle text-primary me-2"></i>Mi Cuenta</h3>
    <?= $msg ?>

    <div class="row g-4">
        <!-- Datos personales -->
        <div class="col-md-7">
            <div class="bg-white rounded-3 shadow-sm p-4 mb-4">
                <h5 class="fw-bold mb-3 border-bottom pb-2">Datos Personales</h5>
                <form method="POST">
                    <input type="hidden" name="accion" value="actualizar_perfil">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="nombre" class="form-control" required value="<?= htmlspecialchars($user['nombre']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Apellido</label>
                            <input type="text" name="apellido" class="form-control" required value="<?= htmlspecialchars($user['apellido']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($user['email']) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" class="form-control" value="<?= htmlspecialchars($user['telefono'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">NIT/CI</label>
                            <input type="text" name="nit" class="form-control" value="<?= htmlspecialchars($user['nit'] ?? '') ?>">
                        </div>
                        <div class="col-12 text-end">
                            <button class="btn btn-primary rounded-pill px-4">Guardar Cambios</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Cambiar contraseña -->
            <div class="bg-white rounded-3 shadow-sm p-4">
                <h5 class="fw-bold mb-3 border-bottom pb-2">Cambiar Contraseña</h5>
                <form method="POST">
                    <input type="hidden" name="accion" value="cambiar_pass">
                    <div class="mb-3">
                        <label class="form-label">Contraseña actual</label>
                        <input type="password" name="pass_actual" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nueva contraseña</label>
                        <input type="password" name="pass_nueva" class="form-control" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirmar nueva contraseña</label>
                        <input type="password" name="pass_confirmar" class="form-control" required minlength="6">
                    </div>
                    <button class="btn btn-outline-primary rounded-pill px-4">Actualizar Contraseña</button>
                </form>
            </div>
        </div>

        <!-- Direcciones -->
        <div class="col-md-5">
            <div class="bg-white rounded-3 shadow-sm p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                    <h5 class="fw-bold mb-0">Mis Direcciones</h5>
                    <button class="btn btn-sm btn-outline-primary rounded-pill" data-bs-toggle="collapse" data-bs-target="#addDir">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>

                <div class="collapse mb-3" id="addDir">
                    <form method="POST" class="border rounded-3 p-3 bg-light">
                        <input type="hidden" name="accion" value="agregar_dir">
                        <div class="mb-2">
                            <label class="form-label form-label-sm">Calle / N°</label>
                            <input type="text" name="calle" class="form-control form-control-sm" required>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col"><input type="text" name="ciudad" class="form-control form-control-sm" placeholder="Ciudad" required></div>
                            <div class="col"><input type="text" name="departamento" class="form-control form-control-sm" placeholder="Departamento" required></div>
                        </div>
                        <div class="mb-2">
                            <input type="text" name="referencia" class="form-control form-control-sm" placeholder="Referencia (opcional)">
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="es_principal" id="esPrincipal">
                            <label class="form-check-label form-label-sm" for="esPrincipal">Marcar como principal</label>
                        </div>
                        <button class="btn btn-sm btn-primary rounded-pill">Guardar</button>
                    </form>
                </div>

                <?php foreach ($direcciones as $dir): ?>
                    <div class="border rounded-3 p-3 mb-2 <?= $dir['es_principal'] ? 'border-primary' : '' ?>">
                        <?php if ($dir['es_principal']): ?>
                            <span class="badge bg-primary mb-1">Principal</span>
                        <?php endif ?>
                        <p class="mb-0 fw-medium"><?= htmlspecialchars($dir['calle']) ?></p>
                        <p class="mb-0 small text-muted"><?= htmlspecialchars($dir['ciudad'] . ', ' . $dir['departamento']) ?></p>
                        <?php if ($dir['referencia']): ?>
                            <p class="mb-0 small text-muted"><?= htmlspecialchars($dir['referencia']) ?></p>
                        <?php endif ?>
                        <a href="mi-cuenta.php?del_dir=<?= $dir['direccion_id'] ?>"
                            class="btn btn-sm btn-link text-danger p-0 mt-1"
                            onclick="return confirm('¿Eliminar esta dirección?')">
                            <i class="bi bi-trash"></i> Eliminar
                        </a>
                    </div>
                <?php endforeach; ?>
                <?php if (!$direcciones): ?>
                    <p class="text-muted small text-center">No tienes direcciones guardadas.</p>
                <?php endif ?>
            </div>

            <div class="mt-3">
                <a href="mis-pedidos.php" class="btn btn-outline-dark rounded-pill w-100">
                    <i class="bi bi-bag-check me-1"></i> Ver Mis Pedidos
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>