-- Depuración controlada de catálogos y bienes de prueba.
-- Generado para revisión. NO ejecutar automáticamente sobre la base principal.
-- No modifica tablas administrativas, de permisos, traspasos, resguardos,
-- movimientos, bajas, resguardantes ni documentos.

START TRANSACTION;

-- Los grupos 5, 6 y 7 fueron confirmados sin activos específicos ni bienes.
-- La condición NOT EXISTS evita borrar un registro si aparecen dependencias.
DELETE FROM grupo_activo
 WHERE id_grupo_activo = 5
   AND id_activo_generico = 1
   AND nombre = 'COMPUTADORAS'
   AND descripcion = 'Equipos de computo personales'
   AND activo = 1
   AND NOT EXISTS (
       SELECT 1 FROM activo_especifico ae
       WHERE ae.id_grupo_activo = grupo_activo.id_grupo_activo
   );
DELETE FROM grupo_activo
 WHERE id_grupo_activo = 6
   AND id_activo_generico = 2
   AND nombre = 'IMPRESORAS'
   AND descripcion = 'Equipos de impresion'
   AND activo = 1
   AND NOT EXISTS (SELECT 1 FROM activo_especifico ae WHERE ae.id_grupo_activo = grupo_activo.id_grupo_activo);
DELETE FROM grupo_activo
 WHERE id_grupo_activo = 7
   AND id_activo_generico = 3
   AND nombre = 'REDES'
   AND descripcion = 'Equipos de comunicacion y conectividad'
   AND activo = 1
   AND NOT EXISTS (SELECT 1 FROM activo_especifico ae WHERE ae.id_grupo_activo = grupo_activo.id_grupo_activo);

-- Reparar la jerarquía de impresión y comunicación.
UPDATE grupo_activo
   SET id_activo_generico = 3
 WHERE id_grupo_activo = 3
   AND nombre = 'IMPRESORAS'
   AND id_activo_generico = 2;

UPDATE grupo_activo
   SET id_activo_generico = 4
 WHERE id_grupo_activo = 4
   AND nombre = 'REDES'
   AND id_activo_generico = 3;

-- La impresora laser debe depender del grupo IMPRESORAS.
UPDATE activo_especifico
   SET id_grupo_activo = 3
 WHERE id_activo_especifico = 4
   AND nombre = 'IMPRESORA LASER'
   AND id_grupo_activo = 2;

-- El bien 2 tiene marca Dell y modelo Latitude 5420: clasificación LAPTOP.
UPDATE bien
   SET id_activo_especifico = 2
 WHERE id_bien = 2
   AND nombre_bien = 'Laptop'
   AND id_activo_especifico = 6
   AND id_marca = 2
   AND id_modelo = 6;

-- El modelo ECOTANK L3250 se corrige a la marca EPSON.
UPDATE modelo
   SET id_marca = 4
 WHERE id_modelo = 4
   AND nombre = 'ECOTANK L3250'
   AND id_marca = 3;

-- El bien 3 es una impresora según su nombre y componentes; se exige todo
-- el estado anterior auditado antes de actualizarlo.
UPDATE bien
   SET id_activo_especifico = 4,
       id_marca = 4,
       id_modelo = 4
 WHERE id_bien = 3
   AND nombre_bien = 'Impresora'
   AND id_activo_especifico = 8
   AND id_marca = 3
   AND id_modelo = 8;

-- Latitude 5420 no es un modelo de monitor; se conserva el bien y se
-- elimina únicamente la asociación de modelo claramente incoherente.
UPDATE bien
   SET id_modelo = NULL
 WHERE id_bien = 8
   AND nombre_bien = '1'
   AND id_activo_especifico = 5
   AND id_marca = 2
   AND id_modelo = 6;

COMMIT;
