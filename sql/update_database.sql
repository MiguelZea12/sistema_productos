-- Script para actualizar la base de datos existente
-- Ejecutar este script si ya tienes la base de datos creada

USE sistema_productos;

ALTER TABLE cajas MODIFY COLUMN codigo_verificacion VARCHAR(50);

CREATE TABLE IF NOT EXISTS configuracion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(50) UNIQUE NOT NULL,
    valor TEXT,
    descripcion VARCHAR(200),
    fecha_modificacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO configuracion (clave, valor, descripcion) VALUES 
('secuencia_caja_actual', '0', 'Número secuencial actual para cajas del día');

-- Crear tabla de egresos si no existe
CREATE TABLE IF NOT EXISTS caja_egresos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caja_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    motivo VARCHAR(200),
    fecha_egreso DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (caja_id) REFERENCES cajas(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    INDEX idx_caja (caja_id),
    INDEX idx_producto (producto_id),
    INDEX idx_fecha (fecha_egreso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;