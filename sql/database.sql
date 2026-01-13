-- Base de datos para Sistema de Gestión de Productos
-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS sistema_productos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE sistema_productos;

-- Tabla de configuración del sistema
CREATE TABLE IF NOT EXISTS configuracion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(50) UNIQUE NOT NULL,
    valor TEXT,
    descripcion VARCHAR(200),
    fecha_modificacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar secuencia inicial de cajas
INSERT INTO configuracion (clave, valor, descripcion) VALUES 
('secuencia_caja_actual', '0', 'Número secuencial actual para cajas del día');

-- Tabla de productos
CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(70) UNIQUE NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    descripcion VARCHAR(200),
    fecha_registro DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de cajas
CREATE TABLE IF NOT EXISTS cajas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_caja VARCHAR(50) UNIQUE NOT NULL,
    qr_code VARCHAR(200) UNIQUE NOT NULL,
    codigo_verificacion VARCHAR(50),
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_cierre DATETIME,
    estado ENUM('abierta', 'cerrada') DEFAULT 'abierta',
    verificada BOOLEAN DEFAULT FALSE,
    fecha_verificacion DATETIME,
    verificada_por VARCHAR(100),
    tiene_discrepancias BOOLEAN DEFAULT FALSE,
    INDEX idx_qr (qr_code),
    INDEX idx_numero (numero_caja)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de discrepancias en verificación
CREATE TABLE IF NOT EXISTS verificacion_discrepancias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caja_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad_esperada INT NOT NULL,
    cantidad_reportada INT NOT NULL,
    observacion VARCHAR(500),
    fecha_reporte DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (caja_id) REFERENCES cajas(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    INDEX idx_caja (caja_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de relación entre productos y cajas
CREATE TABLE IF NOT EXISTS caja_productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caja_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    fecha_agregado DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (caja_id) REFERENCES cajas(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    INDEX idx_caja (caja_id),
    INDEX idx_producto (producto_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de egresos de productos de cajas
CREATE TABLE IF NOT EXISTS caja_egresos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    caja_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    motivo VARCHAR(200),
    comentario TEXT,
    fecha_egreso DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (caja_id) REFERENCES cajas(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    INDEX idx_caja (caja_id),
    INDEX idx_producto (producto_id),
    INDEX idx_fecha (fecha_egreso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar algunos datos de ejemplo
INSERT INTO productos (codigo, nombre, descripcion) VALUES
('PROD001', 'Producto Ejemplo 1', 'Descripción del producto 1'),
('PROD002', 'Producto Ejemplo 2', 'Descripción del producto 2');
