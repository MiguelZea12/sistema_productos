-- Script para actualizar la VIEW inventario_por_bodega
-- Ahora considera: cantidad empaquetada + ingresos - egresos

DROP VIEW IF EXISTS inventario_por_bodega;

CREATE VIEW inventario_por_bodega AS
SELECT 
    b.id as bodega_id,
    b.nombre as bodega_nombre,
    p.id as producto_id,
    p.codigo as producto_codigo,
    p.nombre as producto_nombre,
    -- Stock = cantidad empaquetada + ingresos - egresos
    COALESCE(cp.cantidad, 0) + 
    COALESCE(ingresos.total, 0) - 
    COALESCE(egresos.total, 0) as stock_total,
    (SELECT COUNT(DISTINCT cp2.caja_id) 
     FROM caja_productos cp2 
     WHERE cp2.producto_id = p.id 
     AND cp2.bodega_id = b.id) as num_cajas
FROM productos p
CROSS JOIN bodegas b
LEFT JOIN (
    SELECT 
        producto_id,
        bodega_id,
        SUM(cantidad) as cantidad
    FROM caja_productos
    GROUP BY producto_id, bodega_id
) cp ON cp.producto_id = p.id AND cp.bodega_id = b.id
LEFT JOIN (
    SELECT 
        producto_id,
        bodega_id,
        SUM(cantidad) as total
    FROM caja_ingresos
    GROUP BY producto_id, bodega_id
) ingresos ON ingresos.producto_id = p.id AND ingresos.bodega_id = b.id
LEFT JOIN (
    SELECT 
        producto_id,
        bodega_id,
        SUM(cantidad) as total
    FROM caja_egresos
    GROUP BY producto_id, bodega_id
) egresos ON egresos.producto_id = p.id AND egresos.bodega_id = b.id
WHERE (COALESCE(cp.cantidad, 0) + COALESCE(ingresos.total, 0) - COALESCE(egresos.total, 0)) > 0
ORDER BY b.nombre, p.nombre;

-- Verificar que la VIEW se actualizó correctamente
SELECT 'VIEW inventario_por_bodega actualizada exitosamente' as mensaje;

-- Mostrar ejemplo de datos
SELECT * FROM inventario_por_bodega LIMIT 10;
