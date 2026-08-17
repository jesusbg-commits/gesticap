-- =====================================================================
--  GESTICA - Sistema de gestión de almacén para carnicería
--  Script de instalación PARA HOSTING (esquema + datos de demostración)
-- =====================================================================
--
--  CÓMO USARLO EN UN HOSTING:
--    1. Crea la base de datos desde el panel de control del hosting
--    2. Entra en su phpMyAdmin y selecciona esa base de datos
--    3. Pestaña "Importar" -> selecciona este archivo -> Continuar
--
--  (Para instalar en local con XAMPP, usa "database.sql" en su lugar.)
--
--  Usuario de prueba:  admin@gestica.com  /  admin123   (Administrador)
--                      empleado@gestica.com / empleado123 (Empleado)
-- =====================================================================

-- NOTA: este archivo NO crea la base de datos, porque los hostings
-- gratuitos no lo permiten: la base de datos se crea desde su panel de
-- control, y aquí solo se importan las tablas y los datos.
--
-- Si vas a instalarlo en local con XAMPP, usa "database.sql" en su lugar.

-- ---------------------------------------------------------------------
--  ROLES Y USUARIOS
-- ---------------------------------------------------------------------

CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

INSERT INTO roles (id, nombre) VALUES
  (1, 'Administrador'),
  (2, 'Empleado');

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  rol_id INT NOT NULL,
  FOREIGN KEY (rol_id) REFERENCES roles(id)
) ENGINE=InnoDB;

-- Contraseñas hasheadas con password_hash() de PHP:
--   admin@gestica.com    -> admin123
--   empleado@gestica.com -> empleado123
INSERT INTO usuarios (nombre, email, password, rol_id) VALUES
  ('Administrador Demo', 'admin@gestica.com',
   '$2y$10$qItXZh2DSj3uwPiAGZZUa.V27Sd7wFtBHo08kKzJcV7bh9fRlpyem', 1),
  ('Empleado Demo', 'empleado@gestica.com',
   '$2y$10$xdf8QSVFA5SKqjMzKDS7geVOsKfrfRLtsXo12iPepR4YzvjUJ7Vjq', 2);

-- ---------------------------------------------------------------------
--  PROVEEDORES Y PRODUCTOS
-- ---------------------------------------------------------------------

CREATE TABLE proveedores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  telefono VARCHAR(30),
  email VARCHAR(150),
  direccion VARCHAR(255)
) ENGINE=InnoDB;

INSERT INTO proveedores (nombre, telefono, email, direccion) VALUES
  ('Carnicasur S.L.', '954112233', 'pedidos@carnicasur.es', 'Pol. Ind. La Isla, Sevilla'),
  ('Avícola del Guadalquivir', '955447788', 'ventas@avicolaguadalquivir.es', 'Ctra. Sevilla-Coria km 8'),
  ('Ganadería Los Alcores', '954667788', 'info@losalcores.es', 'Carmona, Sevilla');

CREATE TABLE productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  categoria VARCHAR(50),
  precio DECIMAL(10,2) NOT NULL COMMENT 'Precio de compra por kg',
  precio_venta DECIMAL(10,2) COMMENT 'Precio de venta por kg (producto entero)',
  stock DECIMAL(10,2) NOT NULL DEFAULT 0,
  lote VARCHAR(50),
  proveedor_id INT,
  archivado TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (proveedor_id) REFERENCES proveedores(id)
) ENGINE=InnoDB;

INSERT INTO productos (nombre, categoria, precio, precio_venta, stock, lote, proveedor_id) VALUES
  ('Pollo entero', 'Aves', 2.20, 3.90, 0, '', 2),
  ('Cerdo (media canal)', 'Cerdo', 3.10, 5.50, 0, '', 1),
  ('Chuletón de ternera', 'Ternera', 12.50, 21.00, 0, '', 3),
  ('Panceta adobada', 'Cerdo', 4.80, 8.20, 0, '', 1);

-- ---------------------------------------------------------------------
--  LOTES Y TRAZABILIDAD
-- ---------------------------------------------------------------------

CREATE TABLE lotes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL COMMENT 'Kg que entraron en el lote',
  cantidad_restante DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Kg que quedan (FEFO)',
  fecha_caducidad DATE NOT NULL,
  procesado TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = ya dado de baja por caducidad',
  FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

CREATE TABLE entradas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  proveedor_id INT NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL,
  fecha DATE NOT NULL,
  lote_id INT DEFAULT NULL,
  codigo_lote VARCHAR(50) DEFAULT NULL COMMENT 'Nº de lote del albarán del proveedor',
  se_trocea TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Obsoleto: el despiece se hace desde su propia página',
  FOREIGN KEY (producto_id) REFERENCES productos(id),
  FOREIGN KEY (proveedor_id) REFERENCES proveedores(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  DESPIECE: piezas que salen de un producto entero
-- ---------------------------------------------------------------------

CREATE TABLE cortes_producto (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  nombre_corte VARCHAR(100) NOT NULL,
  rendimiento_pct DECIMAL(5,2) DEFAULT NULL COMMENT '% del peso total que representa esta pieza',
  precio_venta DECIMAL(10,2) NOT NULL,
  stock_actual DECIMAL(10,2) NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

-- Despiece típico de un pollo (suma 76%; el 24% restante es hueso y piel)
INSERT INTO cortes_producto (producto_id, nombre_corte, rendimiento_pct, precio_venta) VALUES
  (1, 'Pechuga', 28.00, 7.90),
  (1, 'Muslos y contramuslos', 27.00, 5.20),
  (1, 'Alitas', 11.00, 3.40),
  (1, 'Carcasa (para caldo)', 10.00, 1.20);

-- Despiece de media canal de cerdo (suma 72%)
INSERT INTO cortes_producto (producto_id, nombre_corte, rendimiento_pct, precio_venta) VALUES
  (2, 'Lomo', 18.00, 9.50),
  (2, 'Costillas', 15.00, 7.20),
  (2, 'Panceta', 14.00, 6.80),
  (2, 'Jamón (pieza)', 25.00, 11.00);

CREATE TABLE despieces (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  lote_id INT NOT NULL,
  usuario_id INT NOT NULL,
  kg_origen DECIMAL(10,2) NOT NULL COMMENT 'Kg de producto entero que se trocearon',
  kg_obtenidos DECIMAL(10,2) NOT NULL COMMENT 'Suma de kg de las piezas obtenidas',
  kg_merma DECIMAL(10,2) NOT NULL COMMENT 'Hueso, piel y recortes',
  fecha DATE NOT NULL,
  FOREIGN KEY (producto_id) REFERENCES productos(id),
  FOREIGN KEY (lote_id) REFERENCES lotes(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Stock de cada pieza obtenida, con su caducidad heredada del lote origen
CREATE TABLE lotes_corte_v2 (
  id INT AUTO_INCREMENT PRIMARY KEY,
  despiece_id INT NOT NULL,
  corte_id INT NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL,
  cantidad_restante DECIMAL(10,2) NOT NULL,
  fecha_caducidad DATE NOT NULL,
  procesado TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (despiece_id) REFERENCES despieces(id),
  FOREIGN KEY (corte_id) REFERENCES cortes_producto(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  SALIDAS: ventas, mermas, consumo y caducados
-- ---------------------------------------------------------------------

CREATE TABLE salidas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  usuario_id INT NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL,
  motivo VARCHAR(50) DEFAULT 'Venta' COMMENT 'Venta | Merma | Consumo | Caducado',
  fecha DATE NOT NULL,
  lote_id INT DEFAULT NULL COMMENT 'Lote del producto entero, si aplica',
  lote_corte_v2_id INT DEFAULT NULL COMMENT 'Lote de la pieza, si se vendió troceado',
  corte_nombre VARCHAR(100) DEFAULT NULL,
  precio_unitario_venta DECIMAL(10,2) DEFAULT NULL COMMENT 'Precio aplicado en el momento de la venta',
  cantidad_equivalente DECIMAL(10,4) DEFAULT NULL COMMENT 'Kg reales descontados del stock',
  entrada_id INT DEFAULT NULL,
  FOREIGN KEY (producto_id) REFERENCES productos(id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  FOREIGN KEY (lote_id) REFERENCES lotes(id),
  FOREIGN KEY (lote_corte_v2_id) REFERENCES lotes_corte_v2(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  TABLÓN DE NOTAS
--  Avisos internos compartidos entre todo el personal del almacén.
-- ---------------------------------------------------------------------

CREATE TABLE notas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  contenido TEXT NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

INSERT INTO notas (usuario_id, contenido, creado_en) VALUES
  (1, 'Recordad revisar la temperatura de la cámara 2 al abrir: ayer marcaba 4 grados.', NOW() - INTERVAL 1 DAY),
  (2, 'El pedido de Avícola del Guadalquivir llega el jueves por la mañana.', NOW() - INTERVAL 3 HOUR);

-- ---------------------------------------------------------------------
--  DATOS DE DEMOSTRACIÓN
--  Un escenario realista: compras recientes, un despiece y varias ventas.
--  Las fechas son relativas a HOY para que la demo siempre tenga sentido.
-- ---------------------------------------------------------------------

-- Entrada 1: 40 kg de pollo entero (caduca en 6 días)
INSERT INTO lotes (producto_id, cantidad, cantidad_restante, fecha_caducidad)
  VALUES (1, 40.00, 40.00, DATE_ADD(CURDATE(), INTERVAL 6 DAY));
SET @lote_pollo = LAST_INSERT_ID();
INSERT INTO entradas (producto_id, proveedor_id, cantidad, fecha, lote_id, codigo_lote)
  VALUES (1, 2, 40.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY), @lote_pollo, 'AV-2026-0341');
UPDATE productos SET stock = stock + 40.00 WHERE id = 1;

-- Entrada 2: 60 kg de media canal de cerdo (caduca en 12 días)
INSERT INTO lotes (producto_id, cantidad, cantidad_restante, fecha_caducidad)
  VALUES (2, 60.00, 60.00, DATE_ADD(CURDATE(), INTERVAL 12 DAY));
SET @lote_cerdo = LAST_INSERT_ID();
INSERT INTO entradas (producto_id, proveedor_id, cantidad, fecha, lote_id, codigo_lote)
  VALUES (2, 1, 60.00, DATE_SUB(CURDATE(), INTERVAL 1 DAY), @lote_cerdo, 'CS-2026-1188');
UPDATE productos SET stock = stock + 60.00 WHERE id = 2;

-- Entrada 3: 15 kg de chuletón (caduca en 4 días, aparecerá en el aviso)
INSERT INTO lotes (producto_id, cantidad, cantidad_restante, fecha_caducidad)
  VALUES (3, 15.00, 15.00, DATE_ADD(CURDATE(), INTERVAL 4 DAY));
SET @lote_ternera = LAST_INSERT_ID();
INSERT INTO entradas (producto_id, proveedor_id, cantidad, fecha, lote_id, codigo_lote)
  VALUES (3, 3, 15.00, CURDATE(), @lote_ternera, 'GA-2026-0077');
UPDATE productos SET stock = stock + 15.00 WHERE id = 3;

-- Despiece: se trocean 20 de los 40 kg de pollo
--   Pechuga 28% = 5.60 | Muslos 27% = 5.40 | Alitas 11% = 2.20 | Carcasa 10% = 2.00
--   Obtenido 15.20 kg | Merma 4.80 kg (24%)
INSERT INTO despieces (producto_id, lote_id, usuario_id, kg_origen, kg_obtenidos, kg_merma, fecha)
  VALUES (1, @lote_pollo, 1, 20.00, 15.20, 4.80, DATE_SUB(CURDATE(), INTERVAL 1 DAY));
SET @despiece = LAST_INSERT_ID();

UPDATE lotes SET cantidad_restante = cantidad_restante - 20.00 WHERE id = @lote_pollo;
UPDATE productos SET stock = stock - 20.00 WHERE id = 1;

INSERT INTO lotes_corte_v2 (despiece_id, corte_id, cantidad, cantidad_restante, fecha_caducidad) VALUES
  (@despiece, 1, 5.60, 5.60, DATE_ADD(CURDATE(), INTERVAL 6 DAY)),
  (@despiece, 2, 5.40, 5.40, DATE_ADD(CURDATE(), INTERVAL 6 DAY)),
  (@despiece, 3, 2.20, 2.20, DATE_ADD(CURDATE(), INTERVAL 6 DAY)),
  (@despiece, 4, 2.00, 2.00, DATE_ADD(CURDATE(), INTERVAL 6 DAY));

UPDATE cortes_producto SET stock_actual = 5.60 WHERE id = 1;
UPDATE cortes_producto SET stock_actual = 5.40 WHERE id = 2;
UPDATE cortes_producto SET stock_actual = 2.20 WHERE id = 3;
UPDATE cortes_producto SET stock_actual = 2.00 WHERE id = 4;

-- La merma del despiece se registra como pérdida, a precio de coste
INSERT INTO salidas (producto_id, usuario_id, cantidad, motivo, fecha, lote_id, corte_nombre, precio_unitario_venta, cantidad_equivalente)
  VALUES (1, 1, 4.80, 'Merma', DATE_SUB(CURDATE(), INTERVAL 1 DAY), @lote_pollo,
          'Despiece (hueso/piel/recortes)', 2.20, 4.80);

-- Algunas ventas de piezas
INSERT INTO salidas (producto_id, usuario_id, cantidad, motivo, fecha, lote_corte_v2_id, corte_nombre, precio_unitario_venta, cantidad_equivalente)
  VALUES (1, 2, 2.50, 'Venta', CURDATE(), 1, 'Pechuga', 7.90, 2.50);
UPDATE lotes_corte_v2 SET cantidad_restante = cantidad_restante - 2.50 WHERE id = 1;
UPDATE cortes_producto SET stock_actual = stock_actual - 2.50 WHERE id = 1;

INSERT INTO salidas (producto_id, usuario_id, cantidad, motivo, fecha, lote_corte_v2_id, corte_nombre, precio_unitario_venta, cantidad_equivalente)
  VALUES (1, 2, 1.20, 'Venta', CURDATE(), 3, 'Alitas', 3.40, 1.20);
UPDATE lotes_corte_v2 SET cantidad_restante = cantidad_restante - 1.20 WHERE id = 3;
UPDATE cortes_producto SET stock_actual = stock_actual - 1.20 WHERE id = 3;

-- Venta de producto entero (chuletón, sin trocear)
INSERT INTO salidas (producto_id, usuario_id, cantidad, motivo, fecha, lote_id, precio_unitario_venta, cantidad_equivalente)
  VALUES (3, 2, 3.00, 'Venta', CURDATE(), @lote_ternera, 21.00, 3.00);
UPDATE lotes SET cantidad_restante = cantidad_restante - 3.00 WHERE id = @lote_ternera;
UPDATE productos SET stock = stock - 3.00 WHERE id = 3;

-- Una merma normal (producto estropeado)
INSERT INTO salidas (producto_id, usuario_id, cantidad, motivo, fecha, lote_id, precio_unitario_venta, cantidad_equivalente)
  VALUES (2, 1, 1.50, 'Merma', CURDATE(), @lote_cerdo, 3.10, 1.50);
UPDATE lotes SET cantidad_restante = cantidad_restante - 1.50 WHERE id = @lote_cerdo;
UPDATE productos SET stock = stock - 1.50 WHERE id = 2;

-- =====================================================================
--  FIN DE LA INSTALACIÓN
-- =====================================================================
