-- Script para agregar campo comentario a caja_egresos
-- Ejecutar solo si la tabla ya existe y no tiene el campo comentario

-- Agregar columna comentario si no existe
ALTER TABLE caja_egresos 
ADD COLUMN IF NOT EXISTS comentario TEXT AFTER motivo;

-- Verificar estructura
DESCRIBE caja_egresos;
