<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';

if (estaLogueado()) {
    header('Location: /ApexTech/index.php');
    exit;
}

$error   = '';
$success = '';
$datos   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'nombre'   => trim($_POST['nombre']   ?? ''),
        'apellido' => trim($_POST['apellido'] ?? ''),
        'email'    => trim($_POST['email']    ?? ''),
        'telefono' => trim($_POST['telefono'] ?? ''),
        'tipo'     => $_POST['tipo']          ?? 'natural',
        'razon_social' => trim($_POST['razon_social'] ?? ''),
        'nit'      => trim($_POST['nit']      ?? ''),
    ];
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    // Validaciones
    if (empty($datos['nombre']) || empty($datos['email']) || empty($password)) {
        $error = 'Los campos nombre, correo y contraseña son obligatorios.';
    } elseif (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no es válido.';
    } elseif (strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($password !== $password2) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $db = getDB();

        // Verificar si el email ya existe
        $stmt = $db->prepare("SELECT usuario_id FROM usuarios WHERE email = ?");
        $stmt->execute([$datos['email']]);
        if ($stmt->fetch()) {
            $error = 'Ya existe una cuenta con ese correo electrónico.';
        } else {
            // Insertar usuario
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO usuarios (nombre, apellido, email, password_hash, rol) VALUES (?, ?, ?, ?, 'cliente')");
            $stmt->execute([$datos['nombre'], $datos['apellido'], $datos['email'], $hash]);
            $usuario_id = $db->lastInsertId();

            // Insertar cliente
            $stmt = $db->prepare("INSERT INTO clientes (usuario_id, tipo_cliente, razon_social, nit, telefono) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $usuario_id,
                $datos['tipo'],
                $datos['tipo'] === 'juridico' ? $datos['razon_social'] : null,
                $datos['tipo'] === 'juridico' ? $datos['nit'] : null,
                $datos['telefono'] ?: null
            ]);

            header('Location: /ApexTech/auth/login.php?registrado=1');
            exit;
        }
    }
}

$pageTitle = 'Crear Cuenta — APEX TECH';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/ApexTech/assets/css/style.css" rel="stylesheet">
</head>

<body class="bg-light">

    <div class="auth-card" style="max-width:560px;">

        <!-- Logo -->
        <div class="auth-logo">
            <a href="/ApexTech/index.php" class="text-decoration-none">
                <i class="bi bi-cpu-fill text-primary"></i>
                <span class="text-dark">APEX</span><span class="text-primary">TECH</span>
            </a>
        </div>

        <h5 class="text-center text-muted mb-4">Crea tu cuenta gratuita</h5>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger rounded-3">
                <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" novalidate>

            <!-- Tipo de cliente -->
            <div class="mb-3">
                <label class="form-label fw-medium">Tipo de cuenta</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="tipo" value="natural"
                        id="tipoNatural" <?= ($datos['tipo'] ?? 'natural') === 'natural' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary" for="tipoNatural">
                        <i class="bi bi-person"></i> Personal
                    </label>
                    <input type="radio" class="btn-check" name="tipo" value="juridico"
                        id="tipoJuridico" <?= ($datos['tipo'] ?? '') === 'juridico' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary" for="tipoJuridico">
                        <i class="bi bi-building"></i> Empresa / Jurídico
                    </label>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-medium">Nombre *</label>
                    <input type="text" name="nombre" class="form-control"
                        value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>"
                        placeholder="Tu nombre" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium">Apellido</label>
                    <input type="text" name="apellido" class="form-control"
                        value="<?= htmlspecialchars($datos['apellido'] ?? '') ?>"
                        placeholder="Tu apellido">
                </div>
            </div>

            <!-- Campos solo para jurídico -->
            <div id="camposJuridico" style="display:none;" class="mt-3">
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label fw-medium">Razón Social *</label>
                        <input type="text" name="razon_social" class="form-control"
                            value="<?= htmlspecialchars($datos['razon_social'] ?? '') ?>"
                            placeholder="Nombre de la empresa">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-medium">NIT *</label>
                        <input type="text" name="nit" class="form-control"
                            value="<?= htmlspecialchars($datos['nit'] ?? '') ?>"
                            placeholder="Ej: 123456789">
                    </div>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-md-7">
                    <label class="form-label fw-medium">Correo electrónico *</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-envelope text-muted"></i></span>
                        <input type="email" name="email" class="form-control"
                            value="<?= htmlspecialchars($datos['email'] ?? '') ?>"
                            placeholder="tu@correo.com" required>
                    </div>
                </div>
                <div class="col-md-5">
                    <label class="form-label fw-medium">Teléfono</label>
                    <input type="text" name="telefono" class="form-control"
                        value="<?= htmlspecialchars($datos['telefono'] ?? '') ?>"
                        placeholder="+591 7XX-XXXX">
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <label class="form-label fw-medium">Contraseña *</label>
                    <input type="password" name="password" class="form-control"
                        placeholder="Mínimo 6 caracteres" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-medium">Repetir contraseña *</label>
                    <input type="password" name="password2" class="form-control"
                        placeholder="Repite la contraseña" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-medium mt-4">
                <i class="bi bi-person-plus me-2"></i>Crear Cuenta
            </button>
        </form>

        <hr class="my-4">
        <p class="text-center text-muted mb-0">
            ¿Ya tienes cuenta?
            <a href="/ApexTech/auth/login.php" class="text-primary fw-medium text-decoration-none">
                Inicia sesión
            </a>
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mostrar/ocultar campos jurídico
        const radios = document.querySelectorAll('input[name="tipo"]');
        const camposJ = document.getElementById('camposJuridico');
        radios.forEach(r => r.addEventListener('change', function() {
            camposJ.style.display = this.value === 'juridico' ? 'block' : 'none';
        }));
        // Estado inicial
        const selected = document.querySelector('input[name="tipo"]:checked');
        if (selected && selected.value === 'juridico') camposJ.style.display = 'block';
    </script>
</body>

</html>