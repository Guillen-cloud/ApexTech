# APEX TECH — Sistema de Comercio Electrónico

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white"/>
  <img src="https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white"/>
  <img src="https://img.shields.io/badge/Bootstrap-5.3.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white"/>
  <img src="https://img.shields.io/badge/XAMPP-7.4+-FB7A24?style=for-the-badge&logo=xampp&logoColor=white"/>
  <img src="https://img.shields.io/badge/Dompdf-2.x-E74C3C?style=for-the-badge"/>
</p>

---

## Información Académica

| Campo           | Detalle                                       |
| --------------- | --------------------------------------------- |
| **Institución** | UPDS — Universidad Privada Domingo Savio      |
| **Materia**     | Sistemas de Información II / Tecnología Web I |
| **Carrera**     | Ingeniería en Sistemas de Información         |
| **Sede**        | Santa Cruz de la Sierra, Bolivia              |
| **Autor**       | Guillen-cloud                                 |
| **Año**         | 2026                                          |

---

## Descripción del Proyecto

**APEX TECH** es un sistema de comercio electrónico completo desarrollado en PHP puro con arquitectura MVC simplificada y base de datos MySQL. El sistema permite la gestión integral de una tienda de tecnología, incluyendo catálogo de productos, carrito de compras, procesamiento de pedidos, generación de facturas en PDF con IVA boliviano (13%), y un panel de administración completo.

El proyecto aplica conceptos de **normalización en 3FN**, **autenticación segura con bcrypt**, **PDO con prepared statements** para prevención de inyección SQL, y generación de documentos PDF mediante la librería Dompdf.

---

## Características Principales

### Vista Pública (Cliente)

- Catálogo de productos con filtros por categoría y marca
- Vista detallada de producto con variantes (color, capacidad, modelo)
- Carrito de compras dinámico con AJAX
- Aplicación de cupones de descuento
- Proceso de checkout con selección/creación de dirección de entrega
- Confirmación de pedido con número correlativo
- Seguimiento de pedido con línea de tiempo visual
- Descarga de **factura en PDF** con desglose de IVA 13% (Ley N° 843, Bolivia)
- Perfil de cliente con historial de pedidos y gestión de contraseña

### Panel de Administración

- **Dashboard** con KPIs en tiempo real: ventas del día, pedidos pendientes, ingresos totales, clientes activos
- **Catálogo**: CRUD completo de productos, categorías, marcas y variantes
- **Inventario**: control de stock por variante con alertas de stock mínimo
- **Pedidos**: lista filtrable por estado, vista detallada, cambio de estado
- **Pagos**: verificación y rechazo de pagos con registro de fecha
- **Envíos**: gestión de envíos con número de tracking y empresa
- **Facturación**: emisión de facturas, listado y generación de PDF
- **Cupones**: creación de cupones por porcentaje o monto fijo
- **Clientes**: listado con historial de compras y tipo (natural/jurídico)
- **Reportes**: ventas por período, productos más vendidos, gráficos con Chart.js

---

## Tecnologías Utilizadas

| Tecnología       | Versión | Uso                                  |
| ---------------- | ------- | ------------------------------------ |
| PHP              | 8.x     | Backend, lógica de negocio           |
| MySQL            | 8.x     | Base de datos relacional (14 tablas) |
| PDO              | —       | Acceso seguro a la base de datos     |
| Bootstrap        | 5.3.3   | Framework CSS responsive             |
| Bootstrap Icons  | 1.11.3  | Iconografía de la interfaz           |
| Chart.js         | 4.4.0   | Gráficos en el dashboard admin       |
| Dompdf           | 2.x     | Generación de facturas en PDF        |
| Apache (XAMPP)   | —       | Servidor web local                   |
| JavaScript (ES6) | —       | Fetch API para carrito AJAX          |

---

## Estructura del Proyecto

```
ApexTech/
├── index.php                     # Catálogo público / página principal
├── producto.php                  # Vista detalle de producto
│
├── auth/
│   ├── login.php                 # Inicio de sesión
│   ├── registro.php              # Registro de cliente (natural/jurídico)
│   └── logout.php
│
├── cliente/
│   ├── carrito.php               # Carrito de compras
│   ├── ajax_carrito.php          # Endpoint AJAX del carrito
│   ├── checkout.php              # Proceso de compra
│   ├── confirmacion.php          # Confirmación de pedido
│   ├── mis-pedidos.php           # Historial de pedidos + descarga factura
│   ├── seguimiento.php           # Seguimiento de envío
│   └── mi-cuenta.php            # Perfil y contraseña
│
├── admin/
│   ├── index.php                 # Dashboard con KPIs
│   ├── catalogo/
│   │   ├── productos.php         # Listado de productos
│   │   ├── guardar_producto.php  # Crear producto
│   │   ├── editar_producto.php   # Editar producto
│   │   ├── variantes.php         # Gestión de variantes
│   │   ├── categorias.php        # CRUD categorías
│   │   └── marcas.php            # CRUD marcas
│   ├── inventario/
│   │   └── stock.php             # Control de stock
│   ├── pedidos/
│   │   ├── lista.php             # Lista de pedidos
│   │   └── ver.php               # Detalle de pedido
│   ├── pagos/
│   │   └── lista.php             # Gestión de pagos
│   ├── envios/
│   │   └── lista.php             # Gestión de envíos
│   ├── facturacion/
│   │   ├── lista.php             # Lista de facturas + emisión
│   │   └── imprimir.php          # Generación PDF (Dompdf)
│   ├── cupones/
│   │   └── lista.php             # CRUD cupones
│   ├── clientes/
│   │   └── lista.php             # Listado de clientes
│   ├── reportes/
│   │   └── index.php             # Reportes y estadísticas
│   └── includes/
│       ├── admin_header.php
│       └── admin_footer.php
│
├── config/
│   └── db.php                    # Conexión PDO (Singleton)
│
├── includes/
│   ├── session.php               # Funciones de sesión y autenticación
│   ├── header.php                # Header público
│   └── footer.php
│
├── database/
│   └── apextech.sql              # Schema completo + datos de prueba
│
└── vendor/                       # Dompdf y dependencias (Composer)
```

---

## Modelo de Base de Datos

El sistema utiliza **14 tablas** normalizadas en Tercera Forma Normal (3FN):

```
usuarios ──────── clientes ──── direcciones
                     │
                     └──────── pedidos ──── detalle_pedido
                                  │              └── variantes ── productos
                                  ├── pagos              └── inventario
                                  ├── envios         categorias
                                  ├── facturas       marcas
                                  └── cupones
```

| Tabla            | Descripción                                   |
| ---------------- | --------------------------------------------- |
| `usuarios`       | Credenciales y rol (admin/cliente)            |
| `clientes`       | Datos extendidos: tipo natural/jurídico, NIT  |
| `direcciones`    | Direcciones de entrega por cliente            |
| `categorias`     | Categorías de productos                       |
| `marcas`         | Marcas/fabricantes                            |
| `productos`      | Catálogo base con precio y descripción        |
| `variantes`      | Variantes por color, capacidad y modelo       |
| `inventario`     | Stock actual y mínimo por variante            |
| `cupones`        | Cupones de descuento (% o monto fijo)         |
| `pedidos`        | Cabecera del pedido con estado y totales      |
| `detalle_pedido` | Líneas de detalle: variante, cantidad, precio |
| `pagos`          | Registro de pagos con estado de verificación  |
| `envios`         | Datos de envío y tracking                     |
| `facturas`       | Facturas con número correlativo y estado      |

---

## Instalación y Configuración

### Requisitos previos

- XAMPP (Apache + PHP 8.x + MySQL 8.x)
- Navegador moderno

### Pasos de instalación

**1. Clonar el repositorio**

```bash
cd C:\xampp\htdocs
git clone https://github.com/Guillen-cloud/ApexTech.git
```

**2. Importar la base de datos**

- Abrir `http://localhost/phpmyadmin`
- Crear base de datos: `apextech`
- Importar: `database/apextech.sql`
- (Opcional para demo/reportes) Importar después: `database/apextech_datos.sql`
  - Este script carga datos de prueba del rubro cómputo (50 productos: 5 por categoría),
    clientes, pedidos, pagos, envíos y facturas.

**3. Verificar conexión** en `config/db.php`:

```php
private $host   = 'localhost';
private $dbname = 'apextech';
private $user   = 'root';
private $pass   = '';          // Cambiar si tiene contraseña
```

**4. Iniciar Apache y MySQL** desde el panel de XAMPP

**5. Acceder al sistema**

| URL                               | Descripción         |
| --------------------------------- | ------------------- |
| `http://localhost/ApexTech`       | Tienda pública      |
| `http://localhost/ApexTech/admin` | Panel administrador |

---

## Credenciales de Prueba

| Perfil        | Email                   | Contraseña          |
| ------------- | ----------------------- | ------------------- |
| Administrador | `admin@apextech.com`    | `admin123`          |
| Cliente demo  | `riki123gb@gmail.com`   | `cliente123`        |
| Cliente       | Registrarse en el sitio | Mínimo 8 caracteres |

---

## Cupones de Descuento (datos de prueba)

| Código    | Tipo       | Valor  | Descripción           |
| --------- | ---------- | ------ | --------------------- |
| `APEX10`  | Porcentaje | 10%    | Descuento general     |
| `DESC50`  | Monto fijo | Bs. 50 | Descuento por importe |
| `PROMO20` | Porcentaje | 20%    | Promoción especial    |

---

## Facturación — Contexto Bolivia

Las facturas generadas cumplen con la normativa tributaria boliviana:

- **Moneda:** Boliviano (Bs.)
- **IVA:** 13% incluido en el precio (se desglosa al emitir factura)
  - Fórmula: Base imponible = Total ÷ 1.13
- **Leyenda:** Factura con derecho a crédito fiscal
- **Base legal:** Ley N° 843 (Texto Ordenado) y D.S. N° 21530
- **Formato:** PDF generado con Dompdf, papel A4

---

## Seguridad Implementada

- Contraseñas hasheadas con **bcrypt** (`password_hash` / `password_verify`)
- Consultas con **PDO Prepared Statements** (previene SQL Injection)
- Control de acceso por rol en cada página (`requiereAdmin()`, `requiereLogin()`)
- Validación de permisos en facturas: cliente solo ve sus propias facturas
- Archivos sensibles protegidos con `.htaccess` (config/, includes/, database/)
- Sanitización de output con `htmlspecialchars()` (previene XSS)
- Validación de valores permitidos en cambios de estado (whitelist)

---

## Autor

**Guillen-cloud**  
Universidad Privada Domingo Savio (UPDS)  
Santa Cruz de la Sierra — Bolivia  
2026

---

<p align="center">
  Desarrollado con fines académicos — UPDS 2026
</p>
