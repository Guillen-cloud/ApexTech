<!-- ═══════════════════════════════════════════════════════════
     FOOTER PRINCIPAL - APEX TECH
════════════════════════════════════════════════════════════ -->
<footer class="bg-dark text-white mt-5 pt-5 pb-3">
    <div class="container">
        <div class="row g-4">

            <!-- Marca -->
            <div class="col-lg-4">
                <h5 class="fw-bold mb-3">
                    <i class="bi bi-cpu-fill text-primary"></i>
                    <span class="text-white">APEX</span><span class="text-primary">TECH</span>
                </h5>
                <p class="text-secondary small">
                    Tu tienda de tecnología de confianza en Santa Cruz de la Sierra.
                    Productos originales, garantizados y con el mejor precio del mercado.
                </p>
                <div class="d-flex gap-3 mt-3">
                    <a href="#" class="text-secondary fs-5"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="text-secondary fs-5"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="text-secondary fs-5"><i class="bi bi-whatsapp"></i></a>
                </div>
            </div>

            <!-- Categorías rápidas -->
            <div class="col-lg-2 col-md-4">
                <h6 class="text-uppercase fw-bold text-primary mb-3">Categorías</h6>
                <ul class="list-unstyled small">
                    <li><a href="/ApexTech/index.php?categoria=1" class="text-secondary text-decoration-none">Laptops</a></li>
                    <li><a href="/ApexTech/index.php?categoria=2" class="text-secondary text-decoration-none">Smartphones</a></li>
                    <li><a href="/ApexTech/index.php?categoria=3" class="text-secondary text-decoration-none">Tablets</a></li>
                    <li><a href="/ApexTech/index.php?categoria=4" class="text-secondary text-decoration-none">Gaming</a></li>
                    <li><a href="/ApexTech/index.php?categoria=5" class="text-secondary text-decoration-none">Audio</a></li>
                </ul>
            </div>

            <!-- Mi cuenta -->
            <div class="col-lg-2 col-md-4">
                <h6 class="text-uppercase fw-bold text-primary mb-3">Mi Cuenta</h6>
                <ul class="list-unstyled small">
                    <li><a href="/ApexTech/auth/login.php" class="text-secondary text-decoration-none">Iniciar Sesión</a></li>
                    <li><a href="/ApexTech/auth/registro.php" class="text-secondary text-decoration-none">Registrarse</a></li>
                    <li><a href="/ApexTech/cliente/mis-pedidos.php" class="text-secondary text-decoration-none">Mis Pedidos</a></li>
                    <li><a href="/ApexTech/cliente/mi-cuenta.php" class="text-secondary text-decoration-none">Mi Perfil</a></li>
                </ul>
            </div>

            <!-- Contacto -->
            <div class="col-lg-4 col-md-4">
                <h6 class="text-uppercase fw-bold text-primary mb-3">Contacto</h6>
                <ul class="list-unstyled small text-secondary">
                    <li class="mb-1"><i class="bi bi-geo-alt text-primary me-2"></i>Calle Beni #325, Santa Cruz, Bolivia</li>
                    <li class="mb-1"><i class="bi bi-telephone text-primary me-2"></i>+591 7XX-XXXX</li>
                    <li class="mb-1"><i class="bi bi-envelope text-primary me-2"></i>ventas@apextech.com</li>
                    <li class="mb-1"><i class="bi bi-clock text-primary me-2"></i>Lun - Sáb: 8:00 - 20:00</li>
                </ul>
            </div>

        </div>

        <hr class="border-secondary mt-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <p class="text-secondary small mb-0">
                &copy; <?= date('Y') ?> APEX TECH. Todos los derechos reservados.
            </p>
            <div class="d-flex gap-3">
                <img src="https://img.icons8.com/color/48/visa.png" height="24" alt="Visa">
                <img src="https://img.icons8.com/color/48/mastercard.png" height="24" alt="Mastercard">
                <img src="https://img.icons8.com/color/48/qr-code.png" height="24" alt="QR">
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- JS propio -->
<script src="/ApexTech/assets/js/main.js"></script>
</body>

</html>