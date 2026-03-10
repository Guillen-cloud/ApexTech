// ============================================================
// APEX TECH - JavaScript Global
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    // ── Auto-ocultar alertas flash ────────────────────────
    const alerts = document.querySelectorAll('.alert-flash, .alert-dismissible');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 4000);
    });

    // ── Botón scroll to top ───────────────────────────────
    const btnTop = document.getElementById('btnScrollTop');
    if (btnTop) {
        window.addEventListener('scroll', function () {
            btnTop.style.display = window.scrollY > 300 ? 'block' : 'none';
        });
        btnTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // ── Confirmar acciones peligrosas ─────────────────────
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(this.dataset.confirm)) {
                e.preventDefault();
            }
        });
    });

    // ── Vista previa de imágenes antes de subir ───────────
    const fileInputs = document.querySelectorAll('input[type=file][data-preview]');
    fileInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            const previewId = this.dataset.preview;
            const preview = document.getElementById(previewId);
            if (preview && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) { preview.src = e.target.result; };
                reader.readAsDataURL(this.files[0]);
            }
        });
    });

});

// ── Función para agregar al carrito (AJAX) ────────────────
function agregarCarrito(varianteId) {
    fetch('/ApexTech/cliente/ajax_carrito.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'accion=agregar&variante_id=' + varianteId
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'ok') {
            // Actualizar contador del carrito en navbar
            const badge = document.querySelector('.navbar .badge');
            if (badge) {
                badge.textContent = data.total;
            } else {
                location.reload();
            }
            mostrarToast('Producto agregado al carrito ✓', 'success');
        } else if (data.status === 'login') {
            // Redirigir al login
            window.location.href = '/ApexTech/auth/login.php?redirect=' + encodeURIComponent(window.location.href);
        } else {
            mostrarToast(data.mensaje || 'Error al agregar', 'danger');
        }
    })
    .catch(() => mostrarToast('Error de conexión', 'danger'));
}

// ── Toast de notificaciones ───────────────────────────────
function mostrarToast(mensaje, tipo = 'success') {
    const toast = document.createElement('div');
    toast.className = `alert alert-${tipo} alert-flash alert-dismissible fade show`;
    toast.innerHTML = mensaje + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
    document.body.appendChild(toast);
    setTimeout(() => {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
    }, 4000);
}
