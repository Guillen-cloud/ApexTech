-- ============================================================
-- APEX TECH — Datos de prueba
-- Ejecutar DESPUÉS de apextech.sql
-- Contraseña clientes: cliente123
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- LIMPIAR DATOS EXISTENTES (orden inverso de FK)
-- ============================================================
DELETE FROM facturas;
DELETE FROM envios;
DELETE FROM pagos;
DELETE FROM detalle_pedido;
DELETE FROM pedidos;
DELETE FROM direcciones;
DELETE FROM clientes;
DELETE FROM inventario;
DELETE FROM variantes;
DELETE FROM cupones;
DELETE FROM productos;
DELETE FROM marcas;
DELETE FROM categorias;
DELETE FROM usuarios WHERE rol = 'cliente';

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 1. CATEGORÍAS (cómputo)
-- ============================================================
INSERT INTO categorias (categoria_id, nombre, descripcion, activo) VALUES
(1,  'Laptops',          'Computadoras portátiles para estudio, trabajo y gaming', 1),
(2,  'Monitores',        'Pantallas Full HD, QHD y 4K para trabajo y gaming',      1),
(3,  'CPU',              'Procesadores Intel y AMD para escritorio',                1),
(4,  'GPU',              'Tarjetas de video NVIDIA y AMD',                          1),
(5,  'Memoria RAM',      'Módulos DDR4 y DDR5 para PC y laptop',                   1),
(6,  'Almacenamiento',   'SSD NVMe, SATA y discos duros',                          1),
(7,  'Placas Madre',     'Motherboards para Intel y AMD',                           1),
(8,  'Gabinetes',        'Cases ATX, mATX y ITX con y sin ventilación RGB',        1),
(9,  'Fuentes de Poder', 'PSU certificadas 80 Plus de 500W a 850W',                1),
(10, 'Periféricos',      'Teclados, mouse, audífonos y pads de escritorio',        1);

-- ============================================================
-- 2. MARCAS
-- ============================================================
INSERT INTO marcas (marca_id, nombre, activo) VALUES
(1,  'HP',       1),
(2,  'ASUS',     1),
(3,  'Lenovo',   1),
(4,  'Intel',    1),
(5,  'AMD',      1),
(6,  'NVIDIA',   1),
(7,  'Samsung',  1),
(8,  'Corsair',  1),
(9,  'MSI',      1),
(10, 'Logitech', 1);

-- ============================================================
-- 3. PRODUCTOS (50)
-- ============================================================
INSERT INTO productos (producto_id, categoria_id, marca_id, nombre, descripcion, precio_base, destacado, activo) VALUES
-- Laptops
(1,  1, 1,  'HP Notebook 15-DY1018CA',      'Laptop 15.6" Intel Core i5 10ª gen, 8GB RAM, 512GB SSD, Windows 10',                                   3283.00, 1, 1),
(2,  1, 2,  'ASUS TUF FX506L',              'Laptop gamer 15.6" Intel Core i5 10ª gen, 16GB RAM, 512GB SSD NVMe, GTX 1650, 144Hz',                  5763.00, 1, 1),
(3,  1, 3,  'Lenovo IdeaPad 3 15ARH05',     'Laptop 15.6" AMD Ryzen 7 4800H, 8GB RAM, 512GB SSD, GTX 1650 Ti, Full HD IPS',                        5883.00, 1, 1),
(4,  1, 1,  'HP Pavilion 16-A0046NR',       'Laptop gamer 16.1" Intel Core i7 10ª gen, 8GB RAM, 256GB SSD, GTX 1650 Ti, Full HD',                   5883.00, 0, 1),
(5,  1, 1,  'HP Omen 15 DH1070WM',          'Laptop gamer 15.6" Intel Core i7 10ª gen, 8GB RAM, 256GB SSD + 1TB HDD, GTX 1660 Ti 6GB',             7123.00, 1, 1),
-- Monitores
(6,  2, 2,  'ASUS VZ249HE 24"',             'Monitor Full HD IPS 24", 75Hz, 5ms, sin bordes, HDMI y VGA',                                           1242.00, 0, 1),
(7,  2, 9,  'MSI G274QPF-QD',               'Monitor gaming QHD 27", 165Hz, 1ms, IPS, DisplayPort + HDMI, FreeSync Premium',                        2898.00, 1, 1),
(8,  2, 7,  'Samsung LF27T350FHLXZL 27"',   'Monitor Full HD 27", 75Hz, panel IPS, AMD FreeSync, HDMI + VGA',                                       1380.00, 0, 1),
-- CPUs
(9,  3, 4,  'Intel Core i5-12400F',         'Procesador Intel 12ª gen, 6 núcleos / 12 hilos, hasta 4.4GHz, socket LGA1700',                          862.50, 0, 1),
(10, 3, 5,  'AMD Ryzen 5 5600X',            'Procesador AMD Zen 3, 6 núcleos / 12 hilos, hasta 4.6GHz, socket AM4, incluye cooler',                  897.00, 1, 1),
(11, 3, 5,  'AMD Ryzen 7 5700X',            'Procesador AMD Zen 3, 8 núcleos / 16 hilos, hasta 4.6GHz, socket AM4, sin cooler',                    1173.00, 0, 1),
-- GPUs
(12, 4, 6,  'NVIDIA GeForce RTX 3060 12GB', 'Tarjeta de video 12GB GDDR6, PCIe 4.0, DLSS 2.0, Ray Tracing, 3x DisplayPort + HDMI',                 2415.00, 1, 1),
(13, 4, 2,  'ASUS ROG Strix RX 6600 XT',   'Tarjeta de video 8GB GDDR6, PCIe 4.0, AMD FreeSync, 2x DisplayPort + 2x HDMI',                        2070.00, 0, 1),
-- RAM
(14, 5, 8,  'Corsair Vengeance LPX 16GB',   'Kit 2x8GB DDR4 3200MHz CL16, compatible XMP 2.0, perfil bajo para coolers grandes',                     483.00, 0, 1),
(15, 5, 8,  'Corsair Vengeance RGB 32GB',   'Kit 2x16GB DDR4 3600MHz CL18, RGB sync iCUE, disipador aluminio',                                       897.00, 1, 1),
-- Almacenamiento
(16, 6, 7,  'Samsung 970 EVO Plus 1TB',     'SSD NVMe M.2 1TB, lectura 3500 MB/s, escritura 3300 MB/s, 5 años garantía',                             828.00, 1, 1),
(17, 6, 7,  'Samsung 870 EVO 2TB SATA',     'SSD SATA 2.5" 2TB, lectura 560 MB/s, escritura 530 MB/s, ideal para laptops y PCs',                    1173.00, 0, 1),
-- Gabinetes
(18, 8, 9,  'MSI MAG FORGE 100R',           'Gabinete ATX mid-tower, 3 ventiladores RGB incluidos, panel lateral vidrio templado, USB 3.0',           621.00, 0, 1),
-- Fuentes de Poder
(19, 9, 8,  'Corsair CV650 650W 80 Plus',   'Fuente de poder 650W certificada 80 Plus Bronze, modular parcial, protección OVP/OCP',                   552.00, 0, 1),
-- Periféricos
(20, 10, 10,'Logitech MK540 Combo',         'Combo teclado inalámbrico + mouse inalámbrico, receptor USB unificador, pila incluida',                  345.00, 0, 1),
-- Monitores
(21, 2,  1, 'HP M24f 23.8"',                'Monitor IPS Full HD 23.8", diseño ultradelgado, 75Hz, AMD FreeSync y HDMI',                            1104.00, 0, 1),
(22, 2,  3, 'Lenovo L24i-40 24"',           'Monitor Full HD 24", panel IPS, 100Hz, ideal para oficina y estudio',                                   1242.00, 0, 1),
-- CPU
(23, 3,  4, 'Intel Core i7-13700F',          'Procesador Intel 13ª gen, 16 núcleos/24 hilos, hasta 5.2GHz, socket LGA1700',                           2070.00, 1, 1),
(24, 3,  5, 'AMD Ryzen 9 7900',              'Procesador AMD Zen 4, 12 núcleos/24 hilos, hasta 5.4GHz, socket AM5',                                    2898.00, 1, 1),
-- GPU
(25, 4,  6, 'NVIDIA GeForce RTX 4060 8GB',   'Tarjeta gráfica 8GB GDDR6, DLSS 3, Ray Tracing, ideal para gaming 1080p/1440p',                         2622.00, 1, 1),
(26, 4,  2, 'ASUS Dual RTX 4060 OC',         'GPU ASUS Dual con overclock de fábrica, 8GB GDDR6, doble ventilador Axial-tech',                         2760.00, 0, 1),
(27, 4,  9, 'MSI Ventus RTX 4070 12GB',      'Tarjeta gráfica MSI Ventus 3X, 12GB GDDR6X, alto rendimiento para gaming y creación',                    4140.00, 1, 1),
-- RAM
(28, 5,  8, 'Corsair Vengeance LPX 32GB',    'Kit 2x16GB DDR4 3200MHz CL16, rendimiento estable para gaming y productividad',                           828.00, 0, 1),
(29, 5,  7, 'Samsung DDR5 16GB 5600',        'Módulo DDR5 16GB 5600MHz para plataformas de nueva generación',                                           621.00, 0, 1),
(30, 5,  8, 'Corsair Dominator 32GB DDR5',   'Kit premium 2x16GB DDR5 6000MHz con disipación avanzada y perfil XMP',                                  1242.00, 1, 1),
-- Almacenamiento
(31, 6,  7, 'Samsung 980 Pro 1TB',           'SSD NVMe PCIe 4.0 1TB, lectura hasta 7000 MB/s, alto rendimiento',                                       1035.00, 1, 1),
(32, 6,  7, 'Samsung T7 1TB Externo',        'SSD externo USB-C 1TB, compacto y veloz para respaldo y transporte de archivos',                         966.00, 0, 1),
(33, 6,  8, 'Corsair MP600 1TB',             'SSD NVMe PCIe 4.0 de 1TB con gran desempeño en cargas y transferencia',                                   1104.00, 0, 1),
-- Placas Madre
(34, 7,  2, 'ASUS PRIME B550M-A II',         'Motherboard mATX para Ryzen AM4, PCIe 4.0, M.2 NVMe y puertos USB 3.2',                                  897.00, 0, 1),
(35, 7,  9, 'MSI PRO B760M-P DDR4',          'Placa madre mATX LGA1700 compatible con Intel 12/13 gen y memoria DDR4',                                 1035.00, 0, 1),
(36, 7,  2, 'ASUS TUF B760-PLUS WIFI',       'Motherboard ATX robusta con WiFi integrado, VRM reforzado y soporte DDR5',                               1587.00, 1, 1),
(37, 7,  9, 'MSI MAG B550 Tomahawk',         'Placa madre ATX AM4 para gaming, excelente VRM y conectividad para expansión',                            1242.00, 0, 1),
(38, 7,  2, 'ASUS ROG Strix B650-A',         'Placa madre AM5 DDR5 para alto rendimiento y setups entusiastas',                                         1863.00, 1, 1),
-- Gabinetes
(39, 8,  9, 'MSI MPG GUNGNIR 110R',          'Gabinete ATX con vidrio templado y ventilación optimizada para gaming',                                    966.00, 0, 1),
(40, 8,  8, 'Corsair 4000D Airflow',         'Case mid-tower ATX con excelente flujo de aire y gestión de cables',                                      1104.00, 1, 1),
(41, 8,  2, 'ASUS A21 Case',                 'Gabinete mATX con frontal mesh, flujo optimizado y diseño minimalista',                                    897.00, 0, 1),
(42, 8,  9, 'MSI MAG Forge M100A',           'Case mATX con panel lateral templado y ventiladores RGB incluidos',                                        759.00, 0, 1),
-- Fuentes de Poder
(43, 9,  8, 'Corsair RM750e 750W',           'PSU 750W 80 Plus Gold, modular, silenciosa y eficiente para gaming',                                      1001.00, 1, 1),
(44, 9,  8, 'Corsair CV550 550W',            'Fuente 550W 80 Plus Bronze para PCs de entrada y gama media',                                              483.00, 0, 1),
(45, 9,  9, 'MSI MAG A650BN',                'PSU 650W 80 Plus Bronze, estable para tarjetas gráficas de gama media',                                   621.00, 0, 1),
(46, 9,  2, 'ASUS TUF Gaming 750B',          'Fuente 750W 80 Plus Bronze con componentes durables para uso intensivo',                                   897.00, 0, 1),
-- Periféricos
(47, 10, 10,'Logitech G502 Hero',            'Mouse gamer de alta precisión con sensor HERO y 11 botones programables',                                  345.00, 1, 1),
(48, 10, 10,'Logitech G Pro X Keyboard',     'Teclado mecánico gamer con switches intercambiables y formato competitivo',                                759.00, 1, 1),
(49, 10, 1, 'HP HyperX Cloud Stinger 2',     'Audífonos gamer con micrófono flexible y audio envolvente para sesiones largas',                           414.00, 0, 1),
(50, 10, 2, 'ASUS TUF M3 Gen II',            'Mouse gamer ergonómico con 8000 DPI, resistente y preciso',                                                276.00, 0, 1);

-- ============================================================
-- 4. VARIANTES
-- ============================================================
INSERT INTO variantes (variante_id, producto_id, sku, color, capacidad, precio_adicional, activo) VALUES
-- HP Notebook (1)
(1,  1,  'HP-15DY-BLK-512',   'Negro',    '8GB/512GB',    0.00,    1),
-- ASUS TUF FX506L (2)
(2,  2,  'ASUS-TUF-BLK-16',   'Negro',    '16GB/512GB',   0.00,    1),
(3,  2,  'ASUS-TUF-BLK-8',    'Negro',    '8GB/512GB',    -483.00, 1),
-- Lenovo IdeaPad (3)
(4,  3,  'LEN-IDEA-GRY-8',    'Gris',     '8GB/512GB',    0.00,    1),
(5,  3,  'LEN-IDEA-GRY-16',   'Gris',     '16GB/512GB',   552.00,  1),
-- HP Pavilion 16 (4)
(6,  4,  'HP-PAV16-SLV-8',    'Plateado', '8GB/256GB',    0.00,    1),
-- HP Omen 15 (5)
(7,  5,  'HP-OMEN-BLK-8',     'Negro',    '8GB/256GB+1TB',0.00,    1),
-- ASUS VZ249 Monitor (6)
(8,  6,  'ASUS-VZ249-BLK',    'Negro',    '24" FHD',      0.00,    1),
-- MSI G274 Monitor (7)
(9,  7,  'MSI-G274-BLK',      'Negro',    '27" QHD',      0.00,    1),
-- Samsung Monitor (8)
(10, 8,  'SAM-F27T-BLK',      'Negro',    '27" FHD',      0.00,    1),
-- Intel i5-12400F (9)
(11, 9,  'INT-I5-12400F',     NULL,       'i5-12400F',    0.00,    1),
-- AMD Ryzen 5 5600X (10)
(12, 10, 'AMD-R5-5600X',      NULL,       'Ryzen 5 5600X',0.00,    1),
-- AMD Ryzen 7 5700X (11)
(13, 11, 'AMD-R7-5700X',      NULL,       'Ryzen 7 5700X',0.00,    1),
-- RTX 3060 (12)
(14, 12, 'NV-RTX3060-12G',    'Negro',    '12GB GDDR6',   0.00,    1),
-- RX 6600 XT (13)
(15, 13, 'AMD-RX6600XT-8G',   'Negro',    '8GB GDDR6',    0.00,    1),
-- Corsair 16GB (14)
(16, 14, 'COR-VEN-16G-3200',  NULL,       '16GB DDR4 3200',0.00,   1),
-- Corsair 32GB (15)
(17, 15, 'COR-VEN-32G-3600',  NULL,       '32GB DDR4 3600',0.00,   1),
-- Samsung 970 EVO 1TB (16)
(18, 16, 'SAM-970EVO-1TB',    NULL,       '1TB NVMe',     0.00,    1),
-- Samsung 870 EVO 2TB (17)
(19, 17, 'SAM-870EVO-2TB',    NULL,       '2TB SATA',     0.00,    1),
-- MSI MAG Forge (18)
(20, 18, 'MSI-FORGE100R-BLK', 'Negro',    'ATX',          0.00,    1),
-- Corsair CV650 (19)
(21, 19, 'COR-CV650-BLK',     'Negro',    '650W',         0.00,    1),
-- Logitech Combo (20)
(22, 20, 'LOG-MK540-BLK',     'Negro',    'Combo',        0.00,    1),
-- Nuevos productos (21-50)
(23, 21, 'HP-M24F-BLK',       'Negro',    '23.8" FHD',    0.00,    1),
(24, 22, 'LEN-L24I-BLK',      'Negro',    '24" FHD',      0.00,    1),
(25, 23, 'INT-I7-13700F',     NULL,       'i7-13700F',    0.00,    1),
(26, 24, 'AMD-R9-7900',       NULL,       'Ryzen 9 7900', 0.00,    1),
(27, 25, 'NV-RTX4060-8G',     'Negro',    '8GB GDDR6',    0.00,    1),
(28, 26, 'ASUS-RTX4060-OC',   'Negro',    '8GB GDDR6',    0.00,    1),
(29, 27, 'MSI-RTX4070-12G',   'Negro',    '12GB GDDR6X',  0.00,    1),
(30, 28, 'COR-LPX-32G-3200',  NULL,       '32GB DDR4',    0.00,    1),
(31, 29, 'SAM-DDR5-16G-5600', NULL,       '16GB DDR5',    0.00,    1),
(32, 30, 'COR-DOM-32G-6000',  NULL,       '32GB DDR5',    0.00,    1),
(33, 31, 'SAM-980PRO-1TB',    NULL,       '1TB NVMe',     0.00,    1),
(34, 32, 'SAM-T7-1TB',        NULL,       '1TB Externo',  0.00,    1),
(35, 33, 'COR-MP600-1TB',     NULL,       '1TB NVMe',     0.00,    1),
(36, 34, 'ASUS-B550M-A2',     NULL,       'AM4 DDR4',     0.00,    1),
(37, 35, 'MSI-B760M-P',       NULL,       'LGA1700 DDR4', 0.00,    1),
(38, 36, 'ASUS-B760-PLUS',    NULL,       'LGA1700 DDR5', 0.00,    1),
(39, 37, 'MSI-B550-TOMA',     NULL,       'AM4 DDR4',     0.00,    1),
(40, 38, 'ASUS-B650A-STRIX',  NULL,       'AM5 DDR5',     0.00,    1),
(41, 39, 'MSI-GUNGNIR-110R',  'Negro',    'ATX',          0.00,    1),
(42, 40, 'COR-4000D-BLK',     'Negro',    'ATX',          0.00,    1),
(43, 41, 'ASUS-A21-BLK',      'Negro',    'mATX',         0.00,    1),
(44, 42, 'MSI-M100A-BLK',     'Negro',    'mATX',         0.00,    1),
(45, 43, 'COR-RM750E-BLK',    'Negro',    '750W',         0.00,    1),
(46, 44, 'COR-CV550-BLK',     'Negro',    '550W',         0.00,    1),
(47, 45, 'MSI-A650BN-BLK',    'Negro',    '650W',         0.00,    1),
(48, 46, 'ASUS-TUF750B',      'Negro',    '750W',         0.00,    1),
(49, 47, 'LOG-G502-HERO',     'Negro',    'Mouse',        0.00,    1),
(50, 48, 'LOG-GPROX-KB',      'Negro',    'Teclado',      0.00,    1),
(51, 49, 'HP-HX-STINGER2',    'Negro',    'Headset',      0.00,    1),
(52, 50, 'ASUS-TUF-M3G2',     'Negro',    'Mouse',        0.00,    1);

-- ============================================================
-- 5. INVENTARIO
-- ============================================================
INSERT INTO inventario (inventario_id, variante_id, stock_actual, stock_minimo) VALUES
(1,  1,  15, 5),  -- HP Notebook
(2,  2,  8,  5),  -- ASUS TUF 16GB
(3,  3,  12, 5),  -- ASUS TUF 8GB
(4,  4,  10, 5),  -- Lenovo 8GB
(5,  5,  6,  5),  -- Lenovo 16GB
(6,  6,  4,  5),  -- HP Pavilion (stock bajo)
(7,  7,  3,  5),  -- HP Omen (stock bajo)
(8,  8,  18, 5),  -- ASUS Monitor 24"
(9,  9,  7,  5),  -- MSI Monitor 27"
(10, 10, 14, 5),  -- Samsung Monitor
(11, 11, 25, 10), -- Intel i5
(12, 12, 20, 10), -- Ryzen 5
(13, 13, 15, 10), -- Ryzen 7
(14, 14, 9,  5),  -- RTX 3060
(15, 15, 11, 5),  -- RX 6600 XT
(16, 16, 30, 10), -- Corsair 16GB
(17, 17, 22, 10), -- Corsair 32GB
(18, 18, 28, 10), -- Samsung NVMe 1TB
(19, 19, 12, 5),  -- Samsung SATA 2TB
(20, 20, 16, 5),  -- MSI Gabinete
(21, 21, 19, 5),  -- Corsair PSU
(22, 22, 35, 10), -- Logitech Combo
(23, 23, 14, 5),
(24, 24, 11, 5),
(25, 25, 18, 10),
(26, 26, 9,  5),
(27, 27, 12, 5),
(28, 28, 8,  5),
(29, 29, 6,  5),
(30, 30, 16, 8),
(31, 31, 13, 8),
(32, 32, 7,  5),
(33, 33, 20, 8),
(34, 34, 9,  5),
(35, 35, 10, 5),
(36, 36, 8,  5),
(37, 37, 7,  5),
(38, 38, 6,  5),
(39, 39, 11, 5),
(40, 40, 9,  5),
(41, 41, 12, 5),
(42, 42, 10, 5),
(43, 43, 15, 5),
(44, 44, 13, 5),
(45, 45, 12, 5),
(46, 46, 10, 5),
(47, 47, 18, 8),
(48, 48, 9,  5),
(49, 49, 14, 5),
(50, 50, 20, 8),
(51, 51, 16, 8),
(52, 52, 17, 8);

-- ============================================================
-- 6. CUPONES
-- ============================================================
INSERT INTO cupones (cupon_id, codigo, tipo, valor, fecha_inicio, fecha_fin, usos_maximos, usos_actuales, activo) VALUES
(1, 'APEX10',      'porcentaje', 10.00, '2025-09-01', '2026-12-31', 100, 15, 1),
(2, 'TECHBS50',    'monto',      50.00, '2025-11-01', '2026-06-30', 50,  12, 1),
(3, 'NAVIDAD20',   'porcentaje', 20.00, '2025-12-15', '2026-01-10', 30,  28, 0),
(4, 'CARNAVAL15',  'porcentaje', 15.00, '2026-02-01', '2026-03-15', 40,  18, 1),
(5, 'GAMING100',   'monto',      100.00,'2026-01-15', '2026-04-30', 20,  8,  1);

-- ============================================================
-- 7. USUARIOS CLIENTES (25)
-- password: cliente123
-- ============================================================
INSERT INTO usuarios (usuario_id, nombre, apellido, email, password_hash, rol, activo) VALUES
(2,  'Ricardo',  'Guillen Bejarano',  'riki123gb@gmail.com',           '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(3,  'María',    'Fernández López',   'maria.fernandez@gmail.com',     '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(4,  'Carlos',   'Rojas Mendoza',     'carlos.rojas@hotmail.com',      '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(5,  'Ana',      'Morales Castro',    'ana.morales@gmail.com',         '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(6,  'Luis',     'Vargas Pérez',      'luis.vargas@outlook.com',       '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(7,  'Daniela',  'Suárez Montaño',    'daniela.suarez@gmail.com',      '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(8,  'Jorge',    'Paredes Quispe',    'jorge.paredes@gmail.com',       '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(9,  'Gabriela', 'Camacho Flores',    'gabriela.camacho@hotmail.com',  '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(10, 'Fernando', 'Salazar Roca',      'fernando.salazar@gmail.com',    '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(11, 'Sofía',    'Cortez Velasco',    'sofia.cortez@outlook.com',      '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(12, 'Miguel',   'Torres Chávez',     'miguel.torres@gmail.com',       '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(13, 'Patricia', 'Ruiz Gutiérrez',    'patricia.ruiz@gmail.com',       '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(14, 'Roberto',  'Castillo Mamani',   'roberto.castillo@hotmail.com',  '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(15, 'Valeria',  'Méndez Soria',      'valeria.mendez@gmail.com',      '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(16, 'Diego',    'Bustamante Lima',   'diego.bustamante@outlook.com',  '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(17, 'Camila',   'Navarro Ocampo',    'camila.navarro@gmail.com',      '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(18, 'Andrés',   'Molina Apaza',      'andres.molina@gmail.com',       '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(19, 'Lucía',    'Herrera Condori',   'lucia.herrera@hotmail.com',     '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(20, 'Pablo',    'Ramos Villaroel',   'pablo.ramos@gmail.com',         '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(21, 'Isabella', 'Céspedes Arias',    'isabella.cespedes@outlook.com', '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(22, 'Sebastián','Aguilar Terrazas',  'sebastian.aguilar@gmail.com',   '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(23, 'Valentina','Pinto Miranda',     'valentina.pinto@gmail.com',     '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(24, 'Joaquín',  'Durán Balcázar',    'joaquin.duran@hotmail.com',     '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(25, 'Martina',  'Quiroga Espinoza',  'martina.quiroga@gmail.com',     '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1),
(26, 'Nicolás',  'Soliz Romero',      'nicolas.soliz@outlook.com',     '$2y$10$.xuQPZV3SLUFlgSWFxi2xejb/dpRhrp1o/W5W3P5rZfdn247NEN8m', 'cliente', 1);

-- ============================================================
-- 8. CLIENTES (extensión)
-- ============================================================
INSERT INTO clientes (cliente_id, usuario_id, tipo_cliente, telefono) VALUES
(1,  2,  'natural', '+591 69643952'),
(2,  3,  'natural', '+591 78123456'),
(3,  4,  'natural', '+591 69104538'),
(4,  5,  'natural', '+591 76234567'),
(5,  6,  'natural', '+591 78108887'),
(6,  7,  'natural', '+591 72345678'),
(7,  8,  'natural', '+591 62203096'),
(8,  9,  'natural', '+591 70456789'),
(9,  10, 'natural', '+591 78089110'),
(10, 11, 'natural', '+591 68567890'),
(11, 12, 'natural', '+591 67868326'),
(12, 13, 'natural', '+591 74678901'),
(13, 14, 'natural', '+591 63557772'),
(14, 15, 'natural', '+591 71789012'),
(15, 16, 'natural', '+591 69890123'),
(16, 17, 'natural', '+591 73901234'),
(17, 18, 'natural', '+591 77012345'),
(18, 19, 'natural', '+591 65123456'),
(19, 20, 'natural', '+591 79234567'),
(20, 21, 'natural', '+591 70345678'),
(21, 22, 'natural', '+591 68456789'),
(22, 23, 'natural', '+591 76567890'),
(23, 24, 'natural', '+591 72678901'),
(24, 25, 'natural', '+591 69789012'),
(25, 26, 'natural', '+591 77890123');

-- ============================================================
-- 9. DIRECCIONES (una por cliente)
-- ============================================================
INSERT INTO direcciones (direccion_id, cliente_id, calle, ciudad, departamento, referencia, es_principal) VALUES
(1,  1,  'Av. Banzer 3er anillo #1234',              'Santa Cruz', 'Santa Cruz', 'Frente a Ventura Mall',              1),
(2,  2,  'Calle Hamiraya #567',                      'Santa Cruz', 'Santa Cruz', 'Zona Equipetrol',                    1),
(3,  3,  'Av. Cristo Redentor km 7',                 'Santa Cruz', 'Santa Cruz', 'Cerca SAGUAPAC',                     1),
(4,  4,  'Calle Ayacucho #890',                      'Cochabamba', 'Cochabamba', 'Zona Central, edificio azul',        1),
(5,  5,  'Av. Blanco Galindo km 4',                  'Cochabamba', 'Cochabamba', 'Cerca del estadio',                  1),
(6,  6,  'Av. Pando #2345',                          'La Paz',     'La Paz',     'Zona Sopocachi, edificio San Miguel',1),
(7,  7,  'Calle Murillo #456',                       'La Paz',     'La Paz',     'Plaza Murillo, cerca del Congreso',  1),
(8,  8,  'Av. Irala #789',                           'Santa Cruz', 'Santa Cruz', 'Zona Norte, casa amarilla',          1),
(9,  9,  'Radial 27 Plan Tres Mil',                  'Santa Cruz', 'Santa Cruz', 'Cerca mercado Los Pozos',            1),
(10, 10, 'Calle Junín #321',                         'Cochabamba', 'Cochabamba', 'Centro, frente a Cinemateca',        1),
(11, 11, 'Av. Circunvalación doble vía La Guardia',  'Santa Cruz', 'Santa Cruz', 'Km 9, condominio Los Jardines',     1),
(12, 12, 'Calle Potosí #654',                        'La Paz',     'La Paz',     'Zona San Pedro',                     1),
(13, 13, 'Av. Bush 2do anillo',                      'Santa Cruz', 'Santa Cruz', 'Cerca de La Ramada',                 1),
(14, 14, 'Calle Heroínas #987',                      'Cochabamba', 'Cochabamba', 'Zona Recoleta',                      1),
(15, 15, 'Av. Beni 4to anillo',                      'Santa Cruz', 'Santa Cruz', 'Zona Urbarí',                        1),
(16, 16, 'Calle Ballivián #234',                     'La Paz',     'La Paz',     'Zona Obrajes',                       1),
(17, 17, 'Radial 13 Av. Santos Dumont',              'Santa Cruz', 'Santa Cruz', 'Zona Norte',                         1),
(18, 18, 'Av. Melchor Pérez de Holguín #456',        'Cochabamba', 'Cochabamba', 'Cala Cala',                          1),
(19, 19, 'Calle 21 de Calacoto',                     'La Paz',     'La Paz',     'Zona Sur, edificio Torres del Poeta',1),
(20, 20, 'Av. Roca y Coronado 3er anillo',           'Santa Cruz', 'Santa Cruz', 'Zona Este',                          1),
(21, 21, 'Calle Sucre #789',                         'Cochabamba', 'Cochabamba', 'Centro histórico',                   1),
(22, 22, 'Av. 6 de Agosto #1011',                    'La Paz',     'La Paz',     'Zona San Miguel',                    1),
(23, 23, 'Radial 10 Plan Tres Mil',                  'Santa Cruz', 'Santa Cruz', 'Zona Plan 3000',                     1),
(24, 24, 'Av. Oquendo #1213',                        'Cochabamba', 'Cochabamba', 'Zona Norte',                         1),
(25, 25, 'Calle Pedro Kramer doble vía La Guardia',  'Santa Cruz', 'Santa Cruz', 'Km 8.5, Condominio Las Palmas',     1);

-- ============================================================
-- 10. PEDIDOS (80) — sept 2025 a marzo 2026
-- ============================================================
INSERT INTO pedidos (pedido_id, usuario_id, cupon_id, direccion_id, numero_pedido, estado, subtotal, descuento, total, metodo_pago, notas, fecha_pedido) VALUES
-- Septiembre 2025 (20 pedidos)
(1,  2,  1, 1,  'PED-000001', 'entregado',  5883.00, 588.30, 5294.70, 'qr',           NULL,                                  '2025-09-03 10:15:00'),
(2,  3,  NULL, 2,  'PED-000002', 'entregado',  1242.00, 0.00,   1242.00, 'efectivo',     'Llamar antes de entregar',            '2025-09-05 14:22:00'),
(3,  4,  NULL, 3,  'PED-000003', 'entregado',  7123.00, 0.00,   7123.00, 'transferencia','Preferencia horario tarde',           '2025-09-07 09:30:00'),
(4,  5,  2, 4,  'PED-000004', 'entregado',  3283.00, 50.00,  3233.00, 'tarjeta',      NULL,                                  '2025-09-08 16:45:00'),
(5,  6,  NULL, 5,  'PED-000005', 'entregado',  2415.00, 0.00,   2415.00, 'qr',           'Dejar con portería si no estoy',      '2025-09-10 11:20:00'),
(6,  7,  1, 6,  'PED-000006', 'entregado',  1380.00, 138.00, 1242.00, 'efectivo',     NULL,                                  '2025-09-12 13:00:00'),
(7,  8,  NULL, 7,  'PED-000007', 'entregado',  897.00,  0.00,   897.00,  'transferencia',NULL,                                  '2025-09-14 15:30:00'),
(8,  9,  NULL, 8,  'PED-000008', 'entregado',  5763.00, 0.00,   5763.00, 'qr',           'Envío urgente por favor',             '2025-09-16 10:05:00'),
(9,  10, 5, 9,  'PED-000009', 'entregado',  2515.00, 100.00, 2415.00, 'tarjeta',      NULL,                                  '2025-09-17 12:40:00'),
(10, 11, NULL, 10, 'PED-000010', 'entregado',  828.00,  0.00,   828.00,  'efectivo',     NULL,                                  '2025-09-19 14:10:00'),
(11, 12, 1, 11, 'PED-000011', 'entregado',  483.00,  48.30,  434.70,  'qr',           'Edificio 3, piso 5',                  '2025-09-20 09:25:00'),
(12, 13, NULL, 12, 'PED-000012', 'entregado',  1173.00, 0.00,   1173.00, 'transferencia',NULL,                                  '2025-09-21 16:50:00'),
(13, 14, NULL, 13, 'PED-000013', 'entregado',  2898.00, 0.00,   2898.00, 'tarjeta',      'Confirmar horario por whatsapp',      '2025-09-22 11:30:00'),
(14, 15, 2, 14, 'PED-000014', 'entregado',  5933.00, 50.00,  5883.00, 'qr',           NULL,                                  '2025-09-24 13:15:00'),
(15, 16, NULL, 15, 'PED-000015', 'entregado',  621.00,  0.00,   621.00,  'efectivo',     NULL,                                  '2025-09-25 15:40:00'),
(16, 17, NULL, 16, 'PED-000016', 'entregado',  2070.00, 0.00,   2070.00, 'transferencia','Entregar en oficina',                 '2025-09-26 10:20:00'),
(17, 18, 1, 17, 'PED-000017', 'entregado',  897.00,  89.70,  807.30,  'qr',           NULL,                                  '2025-09-27 14:00:00'),
(18, 19, NULL, 18, 'PED-000018', 'entregado',  345.00,  0.00,   345.00,  'efectivo',     NULL,                                  '2025-09-28 09:50:00'),
(19, 20, NULL, 19, 'PED-000019', 'cancelado',  3283.00, 0.00,   3283.00, 'tarjeta',      'Cliente canceló por duplicado',       '2025-09-29 11:00:00'),
(20, 21, 4, 20, 'PED-000020', 'entregado',  2415.00, 362.25, 2052.75, 'qr',           NULL,                                  '2025-09-30 16:30:00'),
-- Octubre 2025 (15 pedidos)
(21, 22, NULL, 21, 'PED-000021', 'entregado',  552.00,  0.00,   552.00,  'efectivo',     NULL,                                  '2025-10-02 10:10:00'),
(22, 23, 1, 22, 'PED-000022', 'entregado',  1380.00, 138.00, 1242.00, 'transferencia',NULL,                                  '2025-10-04 12:25:00'),
(23, 24, NULL, 23, 'PED-000023', 'entregado',  862.50,  0.00,   862.50,  'qr',           NULL,                                  '2025-10-06 15:00:00'),
(24, 25, NULL, 24, 'PED-000024', 'entregado',  5763.00, 0.00,   5763.00, 'tarjeta',      'Equipo para la universidad',          '2025-10-08 09:45:00'),
(25, 26, 5, 25, 'PED-000025', 'entregado',  2515.00, 100.00, 2415.00, 'qr',           NULL,                                  '2025-10-10 13:50:00'),
(26, 2,  NULL, 1,  'PED-000026', 'entregado',  1242.00, 0.00,   1242.00, 'efectivo',     'Segundo pedido',                      '2025-10-12 11:20:00'),
(27, 3,  4, 2,  'PED-000027', 'entregado',  2415.00, 362.25, 2052.75, 'transferencia',NULL,                                  '2025-10-14 14:35:00'),
(28, 4,  NULL, 3,  'PED-000028', 'entregado',  897.00,  0.00,   897.00,  'qr',           NULL,                                  '2025-10-16 10:05:00'),
(29, 5,  NULL, 4,  'PED-000029', 'entregado',  1173.00, 0.00,   1173.00, 'tarjeta',      NULL,                                  '2025-10-18 16:10:00'),
(30, 6,  1, 5,  'PED-000030', 'entregado',  828.00,  82.80,  745.20,  'qr',           NULL,                                  '2025-10-20 12:40:00'),
(31, 7,  NULL, 6,  'PED-000031', 'entregado',  345.00,  0.00,   345.00,  'efectivo',     NULL,                                  '2025-10-22 09:15:00'),
(32, 8,  NULL, 7,  'PED-000032', 'cancelado',  5883.00, 0.00,   5883.00, 'transferencia','Problemas con el pago',               '2025-10-24 11:50:00'),
(33, 9,  NULL, 8,  'PED-000033', 'entregado',  2898.00, 0.00,   2898.00, 'qr',           'Regalo para hijo',                    '2025-10-26 15:25:00'),
(34, 10, 2, 9,  'PED-000034', 'entregado',  483.00,  50.00,  433.00,  'tarjeta',      NULL,                                  '2025-10-28 13:00:00'),
(35, 11, NULL, 10, 'PED-000035', 'entregado',  621.00,  0.00,   621.00,  'efectivo',     NULL,                                  '2025-10-30 10:30:00'),
-- Noviembre 2025 (12 pedidos)
(36, 12, NULL, 11, 'PED-000036', 'entregado',  2070.00, 0.00,   2070.00, 'qr',           NULL,                                  '2025-11-01 14:20:00'),
(37, 13, 4, 12, 'PED-000037', 'entregado',  5883.00, 882.45, 5000.55, 'transferencia','Armando PC gamer',                    '2025-11-03 11:00:00'),
(38, 14, NULL, 13, 'PED-000038', 'entregado',  1242.00, 0.00,   1242.00, 'tarjeta',      NULL,                                  '2025-11-05 16:45:00'),
(39, 15, NULL, 14, 'PED-000039', 'entregado',  3283.00, 0.00,   3283.00, 'qr',           'Para trabajo remoto',                 '2025-11-07 09:30:00'),
(40, 16, 1, 15, 'PED-000040', 'entregado',  897.00,  89.70,  807.30,  'efectivo',     NULL,                                  '2025-11-09 12:15:00'),
(41, 17, NULL, 16, 'PED-000041', 'entregado',  2415.00, 0.00,   2415.00, 'transferencia',NULL,                                  '2025-11-11 15:00:00'),
(42, 18, NULL, 17, 'PED-000042', 'entregado',  828.00,  0.00,   828.00,  'qr',           NULL,                                  '2025-11-13 10:25:00'),
(43, 19, 5, 18, 'PED-000043', 'entregado',  2515.00, 100.00, 2415.00, 'tarjeta',      'Upgrade PC',                          '2025-11-15 13:40:00'),
(44, 20, NULL, 19, 'PED-000044', 'entregado',  1380.00, 0.00,   1380.00, 'qr',           NULL,                                  '2025-11-17 11:10:00'),
(45, 21, NULL, 20, 'PED-000045', 'cancelado',  5763.00, 0.00,   5763.00, 'efectivo',     'Cliente no respondió',                '2025-11-19 14:50:00'),
(46, 22, 4, 21, 'PED-000046', 'entregado',  897.00,  134.55, 762.45,  'transferencia',NULL,                                  '2025-11-21 09:00:00'),
(47, 23, NULL, 22, 'PED-000047', 'entregado',  345.00,  0.00,   345.00,  'qr',           NULL,                                  '2025-11-23 16:20:00'),
-- Diciembre 2025 (10 pedidos)
(48, 24, NULL, 23, 'PED-000048', 'entregado',  2898.00, 0.00,   2898.00, 'tarjeta',      'Regalo navideño',                     '2025-12-01 10:30:00'),
(49, 25, 1, 24, 'PED-000049', 'entregado',  5883.00, 588.30, 5294.70, 'qr',           'Para el negocio familiar',            '2025-12-05 12:00:00'),
(50, 26, NULL, 25, 'PED-000050', 'entregado',  1242.00, 0.00,   1242.00, 'efectivo',     NULL,                                  '2025-12-08 15:15:00'),
(51, 2,  NULL, 1,  'PED-000051', 'entregado',  2415.00, 0.00,   2415.00, 'transferencia','Tercer pedido',                      '2025-12-10 09:45:00'),
(52, 3,  2, 2,  'PED-000052', 'entregado',  828.00,  50.00,  778.00,  'qr',           NULL,                                  '2025-12-12 13:30:00'),
(53, 4,  NULL, 3,  'PED-000053', 'entregado',  5763.00, 0.00,   5763.00, 'tarjeta',      'Setup completo',                      '2025-12-15 11:00:00'),
(54, 5,  NULL, 4,  'PED-000054', 'entregado',  483.00,  0.00,   483.00,  'efectivo',     NULL,                                  '2025-12-18 14:20:00'),
(55, 6,  4, 5,  'PED-000055', 'entregado',  897.00,  134.55, 762.45,  'qr',           NULL,                                  '2025-12-20 10:10:00'),
(56, 7,  NULL, 6,  'PED-000056', 'entregado',  1380.00, 0.00,   1380.00, 'transferencia',NULL,                                  '2025-12-23 16:00:00'),
(57, 8,  NULL, 7,  'PED-000057', 'cancelado',  3283.00, 0.00,   3283.00, 'tarjeta',      'Cambió de opinión',                   '2025-12-26 12:30:00'),
-- Enero 2026 (10 pedidos)
(58, 9,  NULL, 8,  'PED-000058', 'entregado',  2070.00, 0.00,   2070.00, 'qr',           NULL,                                  '2026-01-03 10:20:00'),
(59, 10, 1, 9,  'PED-000059', 'entregado',  2415.00, 241.50, 2173.50, 'efectivo',     NULL,                                  '2026-01-05 14:00:00'),
(60, 11, NULL, 10, 'PED-000060', 'entregado',  828.00,  0.00,   828.00,  'transferencia',NULL,                                  '2026-01-08 11:40:00'),
(61, 12, 5, 11, 'PED-000061', 'enviado',     5963.00, 100.00, 5863.00, 'qr',           'En camino',                           '2026-01-10 09:15:00'),
(62, 13, NULL, 12, 'PED-000062', 'enviado',     1242.00, 0.00,   1242.00, 'tarjeta',      'Despachado',                          '2026-01-12 15:30:00'),
(63, 14, NULL, 13, 'PED-000063', 'entregado',  897.00,  0.00,   897.00,  'efectivo',     NULL,                                  '2026-01-14 12:50:00'),
(64, 15, NULL, 14, 'PED-000064', 'enviado',     5883.00, 0.00,   5883.00, 'transferencia','En ruta',                             '2026-01-16 10:00:00'),
(65, 16, 4, 15, 'PED-000065', 'entregado',  2415.00, 362.25, 2052.75, 'qr',           NULL,                                  '2026-01-18 13:25:00'),
(66, 17, NULL, 16, 'PED-000066', 'enviado',     1380.00, 0.00,   1380.00, 'tarjeta',      'En tránsito',                         '2026-01-20 11:10:00'),
(67, 18, NULL, 17, 'PED-000067', 'enviado',     3283.00, 0.00,   3283.00, 'qr',           'Enviado hoy',                         '2026-01-22 14:45:00'),
-- Febrero 2026 (8 pedidos)
(68, 19, NULL, 18, 'PED-000068', 'enviado',     2898.00, 0.00,   2898.00, 'efectivo',     'Despachado',                          '2026-02-01 09:30:00'),
(69, 20, 1, 19, 'PED-000069', 'enviado',     828.00,  82.80,  745.20,  'transferencia','Confirmado envío',                    '2026-02-03 12:00:00'),
(70, 21, NULL, 20, 'PED-000070', 'enviado',     2415.00, 0.00,   2415.00, 'qr',           'En distribución',                     '2026-02-05 15:20:00'),
(71, 22, NULL, 21, 'PED-000071', 'procesando',  5763.00, 0.00,   5763.00, 'tarjeta',      'Preparando envío',                    '2026-02-10 10:40:00'),
(72, 23, NULL, 22, 'PED-000072', 'procesando',  1242.00, 0.00,   1242.00, 'efectivo',     'En bodega',                           '2026-02-12 13:15:00'),
(73, 24, 5, 23, 'PED-000073', 'procesando',  2515.00, 100.00, 2415.00, 'qr',           'Verificando stock',                   '2026-02-15 11:30:00'),
(74, 25, NULL, 24, 'PED-000074', 'enviado',     897.00,  0.00,   897.00,  'transferencia','Salió de bodega',                     '2026-02-18 14:00:00'),
(75, 26, NULL, 25, 'PED-000075', 'cancelado',  7123.00, 0.00,   7123.00, 'tarjeta',      'Stock insuficiente',                  '2026-02-20 09:50:00'),
-- Marzo 2026 (5 pedidos hasta hoy 09/03)
(76, 2,  4, 1,  'PED-000076', 'enviado',     2415.00, 362.25, 2052.75, 'qr',           'Salió ayer',                          '2026-03-01 10:00:00'),
(77, 3,  NULL, 2,  'PED-000077', 'enviado',     1380.00, 0.00,   1380.00, 'efectivo',     'En camino',                           '2026-03-03 12:20:00'),
(78, 4,  NULL, 3,  'PED-000078', 'procesando',  5883.00, 0.00,   5883.00, 'transferencia','Embalando',                           '2026-03-05 15:10:00'),
(79, 5,  NULL, 4,  'PED-000079', 'procesando',  828.00,  0.00,   828.00,  'qr',           'Verificando pago',                    '2026-03-07 11:00:00'),
(80, 6,  1, 5,  'PED-000080', 'pendiente',    3283.00, 328.30, 2954.70, 'tarjeta',      'Recién ingresado',                    '2026-03-09 08:30:00');

-- ============================================================
-- 11. DETALLE PEDIDO
-- 1 línea principal por pedido (coherente con subtotal)
-- ============================================================
INSERT INTO detalle_pedido (pedido_id, variante_id, cantidad, precio_unitario, subtotal)
SELECT
    p.pedido_id,
    ((p.pedido_id - 1) % 22) + 1 AS variante_id,
    1 AS cantidad,
    p.subtotal AS precio_unitario,
    p.subtotal AS subtotal
FROM pedidos p;

-- ============================================================
-- 12. PAGOS
-- ============================================================
INSERT INTO pagos (pedido_id, metodo, monto, referencia, estado, fecha_pago, fecha_verificacion)
SELECT
    p.pedido_id,
    CASE
        WHEN p.metodo_pago IN ('tarjeta','transferencia','qr','efectivo') THEN p.metodo_pago
        ELSE 'efectivo'
    END AS metodo,
    p.total AS monto,
    CONCAT('REF-', DATE_FORMAT(p.fecha_pedido, '%Y%m%d'), '-', LPAD(p.pedido_id, 4, '0')) AS referencia,
    CASE
        WHEN p.estado = 'cancelado' THEN 'rechazado'
        WHEN p.estado = 'pendiente' THEN 'pendiente'
        ELSE 'verificado'
    END AS estado,
    p.fecha_pedido AS fecha_pago,
    CASE
        WHEN p.estado IN ('entregado','enviado','procesando') THEN DATE_ADD(p.fecha_pedido, INTERVAL 2 HOUR)
        ELSE NULL
    END AS fecha_verificacion
FROM pedidos p;

-- ============================================================
-- 13. ENVIOS
-- Solo para pedidos enviados o entregados
-- ============================================================
INSERT INTO envios (pedido_id, empresa_envio, numero_tracking, fecha_envio, fecha_entrega_estimada, estado)
SELECT
    p.pedido_id,
    CASE (p.pedido_id % 4)
        WHEN 0 THEN 'DHL Bolivia'
        WHEN 1 THEN 'Bolivia Courier'
        WHEN 2 THEN 'Trans Copacabana Carga'
        ELSE 'Nacional Express'
    END AS empresa_envio,
    CONCAT('TRK-', DATE_FORMAT(p.fecha_pedido, '%Y%m'), '-', LPAD(p.pedido_id, 5, '0')) AS numero_tracking,
    DATE(DATE_ADD(p.fecha_pedido, INTERVAL 1 DAY)) AS fecha_envio,
    DATE(DATE_ADD(p.fecha_pedido, INTERVAL 5 DAY)) AS fecha_entrega_estimada,
    CASE
        WHEN p.estado = 'entregado' THEN 'entregado'
        ELSE 'en_camino'
    END AS estado
FROM pedidos p
WHERE p.estado IN ('enviado','entregado');

-- ============================================================
-- 14. FACTURAS
-- Solo para pedidos entregados
-- ============================================================
INSERT INTO facturas (pedido_id, numero_factura, monto_total, estado, fecha_emision)
SELECT
    p.pedido_id,
    CONCAT('FAC-2026-', LPAD(p.pedido_id, 6, '0')) AS numero_factura,
    p.total AS monto_total,
    'pagada' AS estado,
    DATE_ADD(p.fecha_pedido, INTERVAL 3 HOUR) AS fecha_emision
FROM pedidos p
WHERE p.estado = 'entregado';

-- ============================================================
-- Ajustes de AUTO_INCREMENT
-- ============================================================
ALTER TABLE usuarios      AUTO_INCREMENT = 27;
ALTER TABLE clientes      AUTO_INCREMENT = 26;
ALTER TABLE direcciones   AUTO_INCREMENT = 26;
ALTER TABLE categorias    AUTO_INCREMENT = 11;
ALTER TABLE marcas        AUTO_INCREMENT = 11;
ALTER TABLE productos     AUTO_INCREMENT = 51;
ALTER TABLE variantes     AUTO_INCREMENT = 53;
ALTER TABLE inventario    AUTO_INCREMENT = 53;
ALTER TABLE cupones       AUTO_INCREMENT = 6;
ALTER TABLE pedidos       AUTO_INCREMENT = 81;

-- Fin dataset
