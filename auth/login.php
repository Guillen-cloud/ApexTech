<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/db.php';

// Si ya está logueado, redirigir
if (estaLogueado()) {
    header('Location: ' . (esAdmin() ? '/ApexTech/admin/index.php' : '/ApexTech/index.php'));
    exit;
}

$error  = '';
$redirect = $_GET['redirect'] ?? $_SESSION['redirect_after_login'] ?? '/ApexTech/index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Por favor completa todos los campos.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT usuario_id, nombre, apellido, email, password_hash, rol, activo FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $user['activo'] && password_verify($password, $user['password_hash'])) {
            $_SESSION['usuario_id'] = $user['usuario_id'];
            $_SESSION['nombre']     = $user['nombre'];
            $_SESSION['rol']        = $user['rol'];

            unset($_SESSION['redirect_after_login']);

            if ($user['rol'] === 'admin') {
                header('Location: /ApexTech/admin/index.php');
            } else {
                header('Location: ' . $redirect);
            }
            exit;
        } else {
            $error = 'Correo o contraseña incorrectos.';
        }
    }
}

$pageTitle = 'Iniciar Sesión — APEX TECH';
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

    <div class="auth-card">

        <!-- Logo -->
        <div class="auth-logo">
            <a href="/ApexTech/index.php" class="text-decoration-none">
                <i class="bi bi-cpu-fill text-primary"></i>
                <span class="text-dark">APEX</span><span class="text-primary">TECH</span>
            </a>
        </div>

        <h5 class="text-center text-muted mb-4">Inicia sesión en tu cuenta</h5>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger rounded-3">
                <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['registrado'])): ?>
            <div class="alert alert-success rounded-3">
                <i class="bi bi-check-circle me-2"></i>Cuenta creada exitosamente. ¡Inicia sesión!
            </div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

            <div class="mb-3">
                <label class="form-label fw-medium">Correo electrónico</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-envelope text-muted"></i></span>
                    <input type="email" name="email" class="form-control"
                        placeholder="tu@correo.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-medium">Contraseña</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-lock text-muted"></i></span>
                    <input type="password" name="password" class="form-control"
                        placeholder="Tu contraseña" required id="inputPassword">
                    <button class="btn btn-outline-secondary" type="button"
                        onclick="togglePassword()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-medium">
                <i class="bi bi-box-arrow-in-right me-2"></i>Ingresar
            </button>
        </form>

        <hr class="my-4">

        <p class="text-center text-muted mb-0">
            ¿No tienes cuenta?
            <a href="/ApexTech/auth/registro.php" class="text-primary fw-medium text-decoration-none">
                Regístrate aquí
            </a>
        </p>

    </div>

    <button id="btnScrollTop" class="btn btn-primary d-none">
        <i class="bi bi-arrow-up"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const input = document.getElementById('inputPassword');
            const icon = document.getElementById('eyeIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }
    </script>
</body>

</html>