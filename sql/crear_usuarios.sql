-- Tabla de usuarios para el sistema de login
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('admin','usuario') NOT NULL DEFAULT 'usuario',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_acceso` datetime DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario` (`usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar usuario administrador por defecto
-- Usuario: admin
-- Contraseña: admin123
INSERT INTO `usuarios` (`usuario`, `nombre`, `password`, `rol`, `activo`) 
VALUES ('admin', 'Administrador', '$2y$10$3QCGP0yWGB6wr0vLHOiZ2utVoZjmA6JmtPxYj1V80cch01c65BS52', 'admin', 1)
ON DUPLICATE KEY UPDATE password = '$2y$10$3QCGP0yWGB6wr0vLHOiZ2utVoZjmA6JmtPxYj1V80cch01c65BS52';

-- Usuario de prueba
-- Usuario: usuario
-- Contraseña: usuario123
INSERT INTO `usuarios` (`usuario`, `nombre`, `password`, `rol`, `activo`) 
VALUES ('usuario', 'Usuario Demo', '$2y$10$7hsuaDtVyo/WrFGXO5Hvx.KxkfitrbqlgPo1bAZ/Jl3JBb2ZCLGzS', 'usuario', 1)
ON DUPLICATE KEY UPDATE password = '$2y$10$7hsuaDtVyo/WrFGXO5Hvx.KxkfitrbqlgPo1bAZ/Jl3JBb2ZCLGzS';
