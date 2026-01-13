-- Script para mejorar el sistema de transferencias
-- Ejecutar este script para agregar soporte completo de ingresos por transferencia

-- 1. Crear tabla de ingresos para registrar entradas por transferencias
CREATE TABLE IF NOT EXISTS caja_ingresos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caja_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    motivo VARCHAR(200),
    comentario TEXT,
    bodega_id INT,
    fecha_ingreso DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (caja_id) REFERENCES cajas(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    FOREIGN KEY (bodega_id) REFERENCES bodegas(id) ON DELETE SET NULL,
    INDEX idx_caja (caja_id),
    INDEX idx_producto (producto_id),
    INDEX idx_bodega (bodega_id),
    INDEX idx_fecha (fecha_ingreso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verificar estructura
DESCRIBE caja_ingresos;
