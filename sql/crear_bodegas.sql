-- ============================================
-- SISTEMA DE BODEGAS - CREACIÓN COMPLETA
-- ============================================

-- 1. Crear tabla de bodegas
CREATE TABLE IF NOT EXISTS bodegas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_estado (estado),
    INDEX idx_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Insertar bodegas por defecto
INSERT INTO bodegas (nombre, descripcion) VALUES
('Bodega Principal', 'Bodega principal de almacenamiento'),
('Bodega Móvil', 'Bodega para productos en tránsito o móviles')
ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion);

-- 3. Agregar campo bodega_id a la tabla cajas
ALTER TABLE cajas 
ADD COLUMN IF NOT EXISTS bodega_id INT DEFAULT 1 AFTER id,
ADD CONSTRAINT fk_cajas_bodega FOREIGN KEY (bodega_id) REFERENCES bodegas(id) ON DELETE SET NULL,
ADD INDEX idx_bodega (bodega_id);

-- 4. Agregar campo bodega_id a caja_productos
ALTER TABLE caja_productos 
ADD COLUMN IF NOT EXISTS bodega_id INT DEFAULT 1 AFTER caja_id,
ADD INDEX idx_bodega_productos (bodega_id);

-- 5. Agregar campo bodega_id a caja_egresos
ALTER TABLE caja_egresos 
ADD COLUMN IF NOT EXISTS bodega_id INT DEFAULT 1 AFTER caja_id,
ADD INDEX idx_bodega_egresos (bodega_id);

-- 6. Crear tabla de transferencias entre bodegas
CREATE TABLE IF NOT EXISTS transferencias_bodega (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caja_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    bodega_origen_id INT NOT NULL,
    bodega_destino_id INT NOT NULL,
    motivo VARCHAR(200),
    comentario TEXT,
    usuario VARCHAR(100),
    fecha_transferencia DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (caja_id) REFERENCES cajas(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    FOREIGN KEY (bodega_origen_id) REFERENCES bodegas(id) ON DELETE CASCADE,
    FOREIGN KEY (bodega_destino_id) REFERENCES bodegas(id) ON DELETE CASCADE,
    INDEX idx_caja (caja_id),
    INDEX idx_origen (bodega_origen_id),
    INDEX idx_destino (bodega_destino_id),
    INDEX idx_fecha (fecha_transferencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Actualizar cajas existentes para asignarlas a bodega principal
UPDATE cajas SET bodega_id = 1 WHERE bodega_id IS NULL;

-- 8. Actualizar caja_productos existentes
UPDATE caja_productos cp
INNER JOIN cajas c ON cp.caja_id = c.id
SET cp.bodega_id = c.bodega_id
WHERE cp.bodega_id IS NULL;

-- 9. Actualizar caja_egresos existentes
UPDATE caja_egresos ce
INNER JOIN cajas c ON ce.caja_id = c.id
SET ce.bodega_id = c.bodega_id
WHERE ce.bodega_id IS NULL;

-- Verificar estructura
SELECT 'Bodegas creadas:' as mensaje;
SELECT * FROM bodegas;

SELECT 'Estructura de cajas:' as mensaje;
DESCRIBE cajas;

SELECT 'Estructura de caja_productos:' as mensaje;
DESCRIBE caja_productos;

SELECT 'Estructura de caja_egresos:' as mensaje;
DESCRIBE caja_egresos;

SELECT 'Estructura de transferencias_bodega:' as mensaje;
DESCRIBE transferencias_bodega;
