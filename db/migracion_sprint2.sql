-- INVENTO - Migración del Sprint 2 (proveedores y stock mínimo)
-- Para una base de datos que YA existe. No borra datos y se puede ejecutar más de una vez.
-- Uso (desde la carpeta del proyecto):  sudo mariadb < db/migracion_sprint2.sql
SET NAMES utf8mb4;
USE bd_inventario;

CREATE TABLE IF NOT EXISTS proveedores (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(100) NOT NULL,
  nit        VARCHAR(30)  NOT NULL UNIQUE,
  telefono   VARCHAR(30)  NULL,
  correo     VARCHAR(100) NULL,
  direccion  VARCHAR(150) NULL
) ENGINE=InnoDB;

ALTER TABLE productos
  ADD COLUMN IF NOT EXISTS stock_minimo INT NOT NULL DEFAULT 5,
  ADD COLUMN IF NOT EXISTS proveedor_id INT NULL;

-- Si se elimina un proveedor, sus productos quedan "Sin asignar" (NULL)
ALTER TABLE productos
  ADD CONSTRAINT fk_productos_proveedor
  FOREIGN KEY IF NOT EXISTS (proveedor_id) REFERENCES proveedores(id) ON DELETE SET NULL;
