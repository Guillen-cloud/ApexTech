-- ============================================================
-- BASE DE DATOS: APEX TECH - Sistema de Comercio Electrónico
-- Normalizada en 3FN | versión corregida
-- ============================================================

DROP DATABASE IF EXISTS apextech;
CREATE DATABASE apextech CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE apextech;

-- ============================================================
-- 1. USUARIOS  (admin y clientes)
-- ============================================================
CREATE TABLE usuarios (
    usuario_id    INT AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(100) NOT NULL,
    apellido      VARCHAR(100),
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol           ENUM('admin','cliente') NOT NULL DEFAULT 'cliente',
    activo        TINYINT(1) NOT NULL DEFAULT 1,
    creado_en     DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- 2. CLIENTES  (extensión Natural / Jurídico)
-- ============================================================
CREATE TABLE clientes (
    cliente_id    INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id    INT NOT NULL UNIQUE,
    tipo_cliente  ENUM('natural','juridico') NOT NULL DEFAULT 'natural',
    razon_social  VARCHAR(200),
    nit           VARCHAR(20),
    telefono      VARCHAR(20),
    creado_en     DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 3. DIRECCIONES
-- ============================================================
CREATE TABLE direcciones (
    direccion_id  INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id    INT NOT NULL,
    calle         VARCHAR(200) NOT NULL,
    ciudad        VARCHAR(100) NOT NULL,
    departamento  VARCHAR(100),
    referencia    VARCHAR(255),
    es_principal  TINYINT(1) DEFAULT 0,
    FOREIGN KEY (cliente_id) REFERENCES clientes(cliente_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 4. CATEGORÍAS
-- ============================================================
CREATE TABLE categorias (
    categoria_id  INT AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(100) NOT NULL,
    descripcion   TEXT,
    activo        TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- ============================================================
-- 5. MARCAS
-- ============================================================
CREATE TABLE marcas (
    marca_id   INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(100) NOT NULL,
    logo_url   VARCHAR(255),
    activo     TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- ============================================================
-- 6. PRODUCTOS
-- ============================================================
CREATE TABLE productos (
    producto_id   INT AUTO_INCREMENT PRIMARY KEY,
    categoria_id  INT NOT NULL,
    marca_id      INT NOT NULL,
    nombre        VARCHAR(200) NOT NULL,
    descripcion   TEXT,
    precio_base   DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    imagen_url    VARCHAR(255),
    destacado     TINYINT(1) DEFAULT 0,
    activo        TINYINT(1) DEFAULT 1,
    creado_en     DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(categoria_id),
    FOREIGN KEY (marca_id)     REFERENCES marcas(marca_id)
) ENGINE=InnoDB;

-- ============================================================
-- 7. VARIANTES  (SKU por color/capacidad)
-- ============================================================
CREATE TABLE variantes (
    variante_id      INT AUTO_INCREMENT PRIMARY KEY,
    producto_id      INT NOT NULL,
    sku              VARCHAR(100) NOT NULL UNIQUE,
    color            VARCHAR(50),
    capacidad        VARCHAR(50),
    modelo           VARCHAR(100),
    precio_adicional DECIMAL(10,2) DEFAULT 0.00,
    imagen_url       VARCHAR(255),
    activo           TINYINT(1) DEFAULT 1,
    FOREIGN KEY (producto_id) REFERENCES productos(producto_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 8. INVENTARIO
-- ============================================================
CREATE TABLE inventario (
    inventario_id  INT AUTO_INCREMENT PRIMARY KEY,
    variante_id    INT NOT NULL UNIQUE,
    stock_actual   INT NOT NULL DEFAULT 0,
    stock_minimo   INT NOT NULL DEFAULT 5,
    actualizado_en DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (variante_id) REFERENCES variantes(variante_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 9. CUPONES
-- ============================================================
CREATE TABLE cupones (
    cupon_id      INT AUTO_INCREMENT PRIMARY KEY,
    codigo        VARCHAR(50) NOT NULL UNIQUE,
    tipo          ENUM('porcentaje','monto') NOT NULL DEFAULT 'porcentaje',
    valor         DECIMAL(10,2) NOT NULL,
    fecha_inicio  DATE NOT NULL,
    fecha_fin     DATE NOT NULL,
    usos_maximos  INT DEFAULT NULL,
    usos_actuales INT DEFAULT 0,
    activo        TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- ============================================================
-- 10. PEDIDOS
-- ============================================================
CREATE TABLE pedidos (
    pedido_id     INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id    INT NOT NULL,
    cupon_id      INT DEFAULT NULL,
    direccion_id  INT NOT NULL,
    numero_pedido VARCHAR(20)  NOT NULL UNIQUE,
    estado        ENUM('pendiente','procesando','enviado','entregado','cancelado') NOT NULL DEFAULT 'pendiente',
    subtotal      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    descuento     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total         DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    metodo_pago   VARCHAR(50),
    notas         TEXT,
    fecha_pedido  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id)   REFERENCES usuarios(usuario_id),
    FOREIGN KEY (cupon_id)     REFERENCES cupones(cupon_id),
    FOREIGN KEY (direccion_id) REFERENCES direcciones(direccion_id)
) ENGINE=InnoDB;

-- ============================================================
-- 11. DETALLE PEDIDO
-- ============================================================
CREATE TABLE detalle_pedido (
    detalle_id      INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id       INT NOT NULL,
    variante_id     INT NOT NULL,
    cantidad        INT NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (pedido_id)   REFERENCES pedidos(pedido_id)  ON DELETE CASCADE,
    FOREIGN KEY (variante_id) REFERENCES variantes(variante_id)
) ENGINE=InnoDB;

-- ============================================================
-- 12. PAGOS
-- ============================================================
CREATE TABLE pagos (
    pago_id            INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id          INT NOT NULL,
    metodo             ENUM('tarjeta','transferencia','qr','efectivo') NOT NULL,
    monto              DECIMAL(10,2) NOT NULL,
    referencia         VARCHAR(100),
    estado             ENUM('pendiente','verificado','rechazado') DEFAULT 'pendiente',
    fecha_pago         DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_verificacion DATETIME DEFAULT NULL,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(pedido_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 13. ENVÍOS
-- ============================================================
CREATE TABLE envios (
    envio_id               INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id              INT NOT NULL UNIQUE,
    empresa_envio          VARCHAR(100),
    numero_tracking        VARCHAR(100),
    fecha_envio            DATE,
    fecha_entrega_estimada DATE,
    estado                 ENUM('preparando','en_camino','entregado','devuelto') NOT NULL DEFAULT 'preparando',
    FOREIGN KEY (pedido_id) REFERENCES pedidos(pedido_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 14. FACTURAS
-- ============================================================
CREATE TABLE facturas (
    factura_id     INT AUTO_INCREMENT PRIMARY KEY,
    pedido_id      INT NOT NULL UNIQUE,
    numero_factura VARCHAR(50) NOT NULL UNIQUE,
    monto_total    DECIMAL(10,2) NOT NULL,
    estado         ENUM('emitida','pagada','anulada') NOT NULL DEFAULT 'emitida',
    fecha_emision  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (pedido_id) REFERENCES pedidos(pedido_id)
) ENGINE=InnoDB;


-- ============================================================
-- DATOS INICIALES
-- ============================================================

-- Admin (password: admin123)
INSERT INTO usuarios (nombre, apellido, email, password_hash, rol) VALUES
('Admin', 'ApexTech', 'admin@apextech.com',
 '$2y$10$K70vTSorvi2a/d/gx2h99u6gI.iWzdmpTEFSye0P0EXBDKoS3w/aa', 'admin');

-- Categorías
INSERT INTO categorias (nombre, descripcion) VALUES
('Laptops',     'Computadoras portátiles de alto rendimiento'),
('Smartphones', 'Teléfonos inteligentes de las mejores marcas'),
('Tablets',     'Tabletas digitales y accesorios'),
('Gaming',      'Periféricos y equipos para gaming'),
('Audio',       'Audífonos, parlantes y equipos de sonido'),
('Accesorios',  'Cables, cargadores y accesorios varios');

-- Marcas
INSERT INTO marcas (nombre) VALUES
('Apple'),('Samsung'),('Dell'),('HP'),('Lenovo'),('Xiaomi'),('Sony'),('JBL');

-- Productos
INSERT INTO productos (categoria_id, marca_id, nombre, descripcion, precio_base, destacado) VALUES
(1, 5, 'Lenovo IdeaPad 3',   'Laptop 15.6" Intel Core i5, 8GB RAM, 512GB SSD',         650.00, 1),
(1, 4, 'HP Pavilion 14',     'Laptop 14" AMD Ryzen 5, 8GB RAM, 256GB SSD',             580.00, 0),
(2, 1, 'iPhone 15',          'Smartphone Apple con chip A16 Bionic, iOS 17',           999.00, 1),
(2, 2, 'Samsung Galaxy A54', 'Smartphone 6.4" AMOLED 120Hz, 128GB',                    380.00, 0),
(4, 7, 'Sony WH-1000XM5',   'Audífonos inalámbricos con cancelación activa de ruido',  320.00, 1),
(5, 8, 'JBL Charge 5',      'Parlante Bluetooth portátil, IPX7, 20h batería',          180.00, 0);

-- Variantes
INSERT INTO variantes (producto_id, sku, color, capacidad) VALUES
(1, 'LEN-IDEA3-GRY-512', 'Gris',    '512GB'),
(1, 'LEN-IDEA3-BLK-256', 'Negro',   '256GB'),
(2, 'HP-PAV14-SLV-256',  'Plateado','256GB'),
(3, 'APL-IP15-BLK-128',  'Negro',   '128GB'),
(3, 'APL-IP15-WHT-128',  'Blanco',  '128GB'),
(3, 'APL-IP15-BLU-256',  'Azul',    '256GB'),
(4, 'SAM-A54-VLT-128',   'Violeta', '128GB'),
(4, 'SAM-A54-BLK-128',   'Negro',   '128GB'),
(5, 'SNY-WH1000XM5-BLK', 'Negro',   NULL),
(6, 'JBL-CHG5-BLU',      'Azul',    NULL);

-- Inventario
INSERT INTO inventario (variante_id, stock_actual, stock_minimo) VALUES
(1,15,3),(2,8,3),(3,12,3),
(4,20,5),(5,18,5),(6,10,5),
(7,25,5),(8,22,5),
(9,7,2),(10,4,2);

-- Cupones de prueba
INSERT INTO cupones (codigo, tipo, valor, fecha_inicio, fecha_fin, usos_maximos) VALUES
('APEX10',  'porcentaje', 10.00, '2026-01-01', '2026-12-31', 100),
('DESC50',  'monto',      50.00, '2026-03-01', '2026-06-30',  50),
('PROMO20', 'porcentaje', 20.00, '2026-03-08', '2026-04-08',  30);
