-- Fase 4: habilita CANCELADO como estado terminal.
-- Ejecutar únicamente después de comprobar SHOW CREATE TABLE traspaso y contar
-- con un respaldo verificable de la base aislada/productiva autorizada.
-- Esta migración no debe ejecutarse desde la aplicación.
ALTER TABLE traspaso MODIFY estado ENUM(
  'CREADO','PENDIENTE_AUTORIZACION','AUTORIZADO','PENDIENTE_ENTREGA',
  'ENTREGA_CONFIRMADA','PENDIENTE_RECEPCION','DOCUMENTOS','FIRMA',
  'PENDIENTE_VALIDACION','VALIDADO','COMPLETADO','RECHAZADO','CANCELADO'
) NOT NULL DEFAULT 'PENDIENTE_VALIDACION';

