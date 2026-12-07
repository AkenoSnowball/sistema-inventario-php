-- INVENTO - Esquema de la base de datos bd_inventario
-- Reconstruido a partir del código y de las capturas de phpMyAdmin de la documentación (tipos de datos originales).
-- Uso:  sudo mariadb < bd_inventario.sql

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS bd_inventario CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bd_inventario;

CREATE TABLE IF NOT EXISTS usuarios (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(100) NOT NULL,
  correo     VARCHAR(100) NOT NULL UNIQUE,
  `contraseña` VARCHAR(255) NOT NULL,            -- hash de password_hash()
  rol        ENUM('Admin','empleado') NOT NULL DEFAULT 'empleado'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS proveedores (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(100) NOT NULL,
  nit        VARCHAR(30)  NOT NULL UNIQUE,
  telefono   VARCHAR(30)  NULL,
  correo     VARCHAR(100) NULL,
  direccion  VARCHAR(150) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS productos (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(100) NOT NULL,
  codigo        VARCHAR(50)  NOT NULL UNIQUE,
  precio        DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock         INT NOT NULL DEFAULT 0,
  stock_minimo  INT NOT NULL DEFAULT 5,            -- alerta cuando stock < stock_minimo
  proveedor_id  INT NULL,
  CONSTRAINT fk_productos_proveedor FOREIGN KEY (proveedor_id) REFERENCES proveedores(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS movimientos (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  producto_id  INT NOT NULL,
  usuario_id   INT NULL,
  tipo         ENUM('entrada','salida') NOT NULL,
  cantidad     INT NOT NULL,
  fecha        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mov_producto FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
  CONSTRAINT fk_mov_usuario  FOREIGN KEY (usuario_id)  REFERENCES usuarios(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

-- Usuario administrador inicial (cámbialo al primer ingreso)
--   correo: admin@invento.local    contraseña: Admin1234!
INSERT INTO usuarios (nombre, correo, `contraseña`, rol)
VALUES ('Administrador', 'admin@invento.local', '$2y$10$5Ud8o9TKDtlIGVXleG/ERuCw.esZRho8lmrJM4pFGJw52hAuZswkS', 'Admin')
ON DUPLICATE KEY UPDATE nombre = nombre;

-- Datos de ejemplo para probar
INSERT INTO proveedores (nombre, nit, telefono, correo, direccion) VALUES
 ('Distribuidora Central', '900123456-7', '+57 300 111 2233', 'ventas@distcentral.example', 'Calle 10 # 5-20, Medellín'),
 ('Papelería Mayorista',   '800987654-3', '+57 310 444 5566', 'pedidos@papmayor.example',   'Carrera 45 # 12-30, Bogotá')
ON DUPLICATE KEY UPDATE nombre = nombre;

INSERT INTO productos (nombre, codigo, precio, stock, stock_minimo, proveedor_id) VALUES
 ('Tornillo 1/4"',      'FER-001', 300,  120, 20, (SELECT id FROM proveedores WHERE nit = '900123456-7')),
 ('Cuaderno 100 hojas', 'PAP-001', 4500,  40, 10, (SELECT id FROM proveedores WHERE nit = '800987654-3')),
 ('Arroz 500 g',        'ABA-001', 2800,   3,  5, NULL)
ON DUPLICATE KEY UPDATE nombre = nombre;
