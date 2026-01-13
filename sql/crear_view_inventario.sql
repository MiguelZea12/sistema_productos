-- Script para crear la VIEW inventario_por_bodega
-- Esta VIEW agrega el inventario de productos por bodega

CREATE OR REPLACE VIEW inventario_por_bodega AS
SELECT 
    b.id as bodega_id,
    b.nombre as bodega_nombre,
    p.id as producto_id,
    p.codigo as producto_codigo,
    p.nombre as producto_nombre,
    SUM(cp.cantidad) as stock_total,
    (SELECT COUNT(DISTINCT cp2.caja_id) 
     FROM caja_productos cp2 
     WHERE cp2.producto_id = p.id 
     AND cp2.bodega_id = b.id 
     AND cp2.cantidad > 0) as num_cajas
FROM caja_productos cp
INNER JOIN productos p ON cp.producto_id = p.id
INNER JOIN bodegas b ON cp.bodega_id = b.id
WHERE cp.cantidad > 0
GROUP BY b.id, b.nombre, p.id, p.codigo, p.nombre
ORDER BY b.nombre, p.nombre;

-- Verificar que la VIEW se creó correctamente
SELECT 'VIEW inventario_por_bodega creada exitosamente' as mensaje;

-- Mostrar ejemplo de datos
SELECT * FROM inventario_por_bodega LIMIT 10;
