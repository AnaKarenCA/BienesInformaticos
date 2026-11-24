# Anexo B Plan y Matriz de Pruebas

## 1. Propósito

Este anexo define las pruebas que deben ejecutarse para validar el sistema BienesInformaticos1 contra la matriz aprobada de requisitos. La matriz separa pruebas funcionales, integración, sistema, seguridad, no funcionales, compatibilidad, recuperación, regresión y aceptación.

El estado inicial de los casos es **No ejecutada**. Una prueba solamente puede cambiar a **Aprobada** o **Fallida** cuando exista un resultado observado y evidencia asociada. Las verificaciones estáticas y las pruebas automatizadas aisladas se registran como evidencia técnica, pero no sustituyen las pruebas manuales de interfaz.

## 2. Base de auditoría

- Requisitos de referencia: 38 requisitos funcionales y 11 no funcionales de la matriz aprobada.
- Prioridad: primero requisitos de alta prioridad; después requisitos de prioridad media.
- Alcance: usuarios, permisos, catálogos, inventario, resguardos, identificación QR, traspasos, documentos, reportes, auditoría, sesiones y recuperación.
- Fuera de alcance: baja patrimonial oficial, bienes inmuebles, fotografías de equipos y sustitución de sistemas patrimoniales.
- La ventana de 7,200 segundos pertenece al token CSRF. No debe registrarse como expiración automática de sesión.
- RF-026 no se usa como requisito independiente en esta matriz: la identificación manual y QR se verifica contra RF-018, RF-025 y RNF-004, conforme a la matriz aprobada.

### Resultado de la auditoría inicial

| Verificación | Resultado | Tratamiento en la matriz |
|---|---|---|
| Sintaxis PHP de controladores, modelos y servicio documental seleccionados | Conforme | Evidencia técnica; repetir en cada entrega |
| Pruebas aisladas sin base de datos: acciones específicas de catálogo, permisos/dependencias, resolución MAC, layout de tarjeta y disponibilidad documental | Conforme | Conservar salida de consola y archivo de prueba |
| Pruebas con MySQL | No ejecutadas en este entorno | Ejecutar en Laragon con MySQL activo y registrar evidencia |
| CriticalSafeguardsTest | Fallida: placeholders repetidos en ramas LIKE de traspasos | Corregir y repetir antes de aprobación |
| BajaResguardanteLayoutTest | Fallida: el formulario no coincide con los dos campos editables esperados | Revisar vista, criterio o prueba; repetir con decisión documentada |
| ResguardoEquipoLayoutTest | Fallida: el PDF de componentes cortos no tiene la cantidad esperada de páginas | Revisar maquetación y repetir |
| Excel | Pendiente de implementación/verificación en la matriz aprobada | No marcar RF-036/RNF-009 como aprobados hasta contar con XLSX válido |
| QR con cámara, responsive, aceptación y recuperación | Pendientes de entorno y evidencia | Ejecutar manualmente con dispositivos y respaldo de prueba |

## 3. Formato de registro de cada caso

Usar una fila por caso en la matriz maestra y una ficha detallada por prueba ejecutada.

| Campo | Qué debe registrarse |
|---|---|
| ID | Identificador único, por ejemplo PF-016 |
| Tipo | Funcional, integración, sistema, seguridad, no funcional, compatibilidad, recuperación, regresión o aceptación |
| Requisito relacionado | RF o RNF que se verifica |
| Módulo y ruta | Módulo y URL utilizada |
| Prioridad | Alta o media según la matriz de requisitos |
| Objetivo | Qué se comprueba |
| Precondiciones | Usuario, permisos, datos y estado previo necesarios |
| Datos de entrada | Valores válidos, inválidos o límite |
| Procedimiento | Pasos ejecutados, sin omitir decisiones del flujo |
| Resultado esperado | Comportamiento exigido por el requisito |
| Resultado obtenido | Comportamiento observado, incluyendo mensajes y estados |
| Estado | No ejecutada, Aprobada, Fallida, Bloqueada o No aplica |
| Evidencia | Captura, respuesta HTTP, consulta SQL, log, archivo generado o video |
| Incidencia | ID de defecto, si aplica |
| Ejecutor y fecha | Persona, ambiente y fecha de ejecución |

Valores permitidos para el resultado: **Aprobada** si el resultado esperado coincide; **Fallida** si existe una desviación; **Bloqueada** si no puede ejecutarse por ambiente o dependencia; **No aplica** solamente con justificación aprobada.

## 4. Matriz maestra de casos

### 4.1 Pruebas funcionales

| ID | Requisito | Módulo | Escenario y datos | Resultado esperado | Prioridad |
|---|---|---|---|---|---|
| PF-001 | RF-001 | Acceso | Credenciales válidas, inválidas y campos vacíos | La cuenta válida entra; las demás son rechazadas sin crear sesión válida | Alta |
| PF-002 | RF-002 | Acceso | Cerrar sesión y volver a una URL privada | La sesión se invalida y la ruta privada exige autenticación | Alta |
| PF-003 | RF-003 | Usuarios | Administrador registra, consulta y modifica un usuario | Los cambios persisten y se muestran en la consulta | Alta |
| PF-004 | RF-004 | Usuarios | Activar y desactivar una cuenta | La cuenta desactivada no puede iniciar sesión; la activada vuelve a operar | Media |
| PF-005 | RF-005 | Seguridad | Crear, consultar y modificar un rol | El rol y sus cambios quedan disponibles | Alta |
| PF-006 | RF-006 | Seguridad | Asociar permisos a rol y rol a usuario | El usuario hereda los permisos configurados | Alta |
| PF-007 | RF-007 | Seguridad | Solicitar directamente una acción sin permiso | El backend deniega la acción aunque se conozca la URL | Alta |
| PF-008 | RF-008, RF-040 | Auditoría | Ejecutar una acción exitosa y una fallida; consultar filtros | Se registra usuario, acción, resultado y fecha; la consulta identifica cada operación | Alta |
| PF-009 | RF-009 | Catálogos | Crear, consultar y editar una unidad administrativa | La unidad se guarda y aparece con sus datos actualizados | Alta |
| PF-010 | RF-010 | Catálogos | Crear unidad hija y consultar jerarquía | La relación padre-hija se conserva y se muestra correctamente | Alta |
| PF-011 | RF-011 | Catálogos | Desactivar unidad con bienes o historial relacionados | Se impide el uso nuevo cuando corresponda y no se pierde la relación histórica | Media |
| PF-012 | RF-012 | Catálogos | Consultar cada catálogo usado en bienes | Se muestran registros activos y datos consistentes | Alta |
| PF-013 | RF-013 | Catálogos | Crear registro con datos válidos, vacíos, duplicados y relación inválida | Se acepta el válido y se rechazan entradas incompletas, duplicadas o inválidas | Alta |
| PF-014 | RF-014 | Catálogos | Editar elemento existente y verificar un formulario relacionado | El cambio persiste y se refleja en los selectores dependientes | Alta |
| PF-015 | RF-015 | Catálogos | Desactivar/reactivar elemento usado por un bien | Se respetan las restricciones de uso y no se rompe el historial | Media |
| PF-016 | RF-016 | Bienes | Registrar bien con identificación, clasificación, características y unidad válidas | Se crea el bien con clave interna, QR, resguardo inicial y movimiento cuando corresponda | Alta |
| PF-017 | RF-017 | Bienes | Editar datos permitidos de un bien existente | Se actualiza el mismo bien sin duplicarlo ni alterar campos protegidos | Alta |
| PF-018 | RF-018 | Inventario | Buscar por clave interna, inventario, serie, NIC/CEA y texto manual | Se muestran los registros correctos y se informa cuando no hay coincidencias | Alta |
| PF-019 | RF-019 | Bienes | Cambiar estado físico u operativo usando valores del catálogo | El estado válido persiste y el inválido se rechaza | Alta |
| PF-020 | RF-020 | Bienes | Registrar dos bienes con datos similares y verificar claves | Cada bien obtiene una clave interna única | Media |
| PF-021 | RF-021 | Resguardos | Asociar un bien a unidad y resguardante compatibles | La custodia vigente queda vinculada a ambos registros | Alta |
| PF-022 | RF-022 | Resguardos | Consultar custodia con bien, responsable y unidad | La consulta presenta las relaciones vigentes e históricas correctas | Alta |
| PF-023 | RF-023 | Resguardos | Cambiar resguardante de un bien con datos válidos | Se cierra la custodia anterior, se crea la nueva y se conserva el antecedente | Alta |
| PF-024 | RF-024 | Historial | Consultar movimientos de un bien después de reasignarlo | El historial muestra fechas, responsables, unidades y snapshots correctos | Media |
| PF-025 | RF-025 | Identificación | Generar QR para un bien y abrir su referencia | El QR se asocia a un solo bien y contiene una referencia recuperable | Alta |
| PF-026 | RF-018, RF-025, RNF-004 | Identificación | Lectura con cámara real y búsqueda manual del mismo bien | Ambos mecanismos localizan el mismo bien sin exponer otro registro | Alta |
| PF-027 | RF-027 | Traspasos | Crear traspaso entre unidades y dentro de la misma unidad | Se guardan origen, destino, responsables, bienes y motivo | Alta |
| PF-028 | RF-028 | Traspasos | Validar traspaso con documentación completa e incompleta | El completo avanza; el incompleto se rechaza con explicación | Alta |
| PF-029 | RF-029 | Traspasos | Rechazar y cancelar en estados permitidos y no permitidos | Se aplica la autorización y el estado; las transiciones inválidas se bloquean | Alta |
| PF-030 | RF-030 | Traspasos | Registrar entrega y recepción | Se guardan responsables, fechas y estados sin perder el expediente | Alta |
| PF-031 | RF-031 | Documentos | Generar resguardo, traspaso y baja | Cada documento contiene los datos vigentes y abre correctamente | Alta |
| PF-032 | RF-032 | Documentos | Visualizar y descargar evidencia asociada | El archivo descargado coincide con la versión almacenada y exige permiso | Alta |
| PF-033 | RF-033 | Documentos | Cargar segunda versión del mismo tipo de evidencia | Se conserva la versión anterior, hash, tamaño, relación y usuario de carga | Media |
| PF-034 | RF-034 | Bienes | Desactivar bien con y sin custodia activa | Se exige confirmación y se respetan las restricciones; el historial no se elimina | Alta |
| PF-035 | RF-035 | Resguardos | Cerrar resguardo con fecha e información de cierre | Se registra el cierre y deja de aparecer como custodia vigente | Media |
| PF-036 | RF-036 | Reportes | Filtrar inventario y exportar PDF | El PDF contiene únicamente el resultado filtrado, abre y conserva formato | Alta |
| PF-037 | RF-036 | Reportes | Filtrar inventario y exportar Excel | Se descarga un XLSX válido con los mismos registros filtrados; si no existe, registrar incidencia | Alta |
| PF-038 | RF-037 | Perfil | Consultar datos propios con cada rol | El usuario ve sus datos y no los de otra cuenta | Media |
| PF-039 | RF-038 | Perfil | Modificar campos autorizados e intentar modificar campos protegidos | Los autorizados se actualizan y los protegidos se rechazan | Media |

### 4.2 Integración y pruebas de sistema

| ID | Requisitos | Flujo | Resultado esperado | Prioridad |
|---|---|---|---|---|
| PI-001 | RF-016, RF-020, RF-021, RF-024 | Registrar bien con resguardante | Bien, clave única, QR, custodia y movimiento quedan relacionados | Alta |
| PI-002 | RF-023, RF-024, RF-027, RF-030 | Traspaso completo entre unidades | Estado, unidad, resguardo, movimiento, eventos y expediente quedan sincronizados | Alta |
| PI-003 | RF-028, RF-031, RF-032, RF-033 | Validar traspaso con evidencia versionada | Sólo se valida con documentación exigida; archivo y versión quedan consultables | Alta |
| PI-004 | RF-018, RF-019, RF-034, RF-036 | Filtrar, cambiar estado y reportar | La consulta y los reportes reflejan el estado real sin incluir registros fuera del filtro | Alta |
| PS-001 | RF-001 a RF-040 | Recorrido completo por los módulos con Administrador, Capturista y Consultor | El flujo general funciona sin errores bloqueantes y cada rol conserva su alcance | Alta |

### 4.3 Pruebas de seguridad

| ID | Requisito | Ataque o escenario | Resultado esperado | Prioridad |
|---|---|---|---|---|
| PSEG-001 | RF-001, RF-002, RNF-011 | Entrar a ruta privada sin sesión y reutilizar sesión cerrada | Se deniega el acceso y la sesión cerrada no puede operar | Alta |
| PSEG-002 | RF-006, RF-007, RNF-003 | Consultor intenta URL y POST de administrador | Se deniega en backend; no se modifica la base | Alta |
| PSEG-003 | RNF-001 | Token CSRF ausente, alterado y con más de 7,200 segundos | La solicitud se rechaza; no hay cambios persistidos | Alta |
| PSEG-004 | RNF-010 | Revisar almacenamiento de contraseñas y recuperación | No hay contraseñas legibles; sólo hashes seguros y tokens no reversibles | Alta |
| PSEG-005 | RNF-011 | Regenerar, invalidar, revocar y expirar sesión | Los identificadores/credenciales anteriores no permiten operar | Alta |
| PSEG-006 | RF-008, RF-040 | Operación permitida, denegada y fallida | Cada evento registra usuario, acción, resultado, fecha y datos permitidos, sin secretos | Alta |
| PSEG-007 | RNF-002, RNF-003 | Enviar IDs inexistentes, modificar parámetros y provocar error transaccional | La operación se revierte y no deja relaciones huérfanas | Alta |

### 4.4 Pruebas no funcionales

| ID | Requisito | Característica | Procedimiento e indicador | Criterio |
|---|---|---|---|---|
| PNF-001 | RNF-002 | Integridad | Comparar conteos y claves antes/después de altas, traspasos, cancelaciones y rollback | Sin huérfanos, duplicados ni cambios parciales |
| PNF-002 | RNF-004 | Compatibilidad QR | Leer QR generado en cámara/dispositivo autorizado | Recupera exactamente el bien asociado |
| PNF-003 | RNF-005 | Responsive | Probar escritorio, tableta y móvil definidos | Sin desbordamiento, superposición ni controles inaccesibles |
| PNF-004 | RNF-006 | Usabilidad | Ejecutar tareas con usuario responsable y registrar errores, dudas y tiempo observado | Etiquetas, mensajes y confirmaciones comprensibles |
| PNF-005 | RNF-007 | Mantenibilidad | Revisar separación de controladores, modelos, vistas y servicios | No hay lógica de acceso a datos duplicada en vistas |
| PNF-006 | RNF-008 | Reutilización | Añadir/ajustar formato o criterio y revisar puntos de cambio | El cambio se realiza sin duplicación innecesaria |
| PNF-007 | RNF-009 | Formato | Abrir PDF y XLSX en aplicaciones compatibles y revisar filtros, columnas y codificación | Archivos válidos, legibles y completos |
| PNF-008 | RNF-009 | Rendimiento | Medir inventario, detalle, búsqueda y exportación con volumen de prueba documentado | Registrar medición; no usar un límite inventado |
| PNF-009 | RNF-002 | Recuperación | Restaurar respaldo en una base de prueba y comparar registros críticos | La información restaurada es íntegra y el sistema vuelve a operar |
| PNF-010 | RNF-005 | Compatibilidad navegador | Ejecutar casos críticos en Chrome, Edge y Firefox disponibles | Resultado equivalente o incidencia documentada |
| PNF-011 | RNF-006 | Accesibilidad básica | Revisar etiquetas, foco, contraste, mensajes y navegación de formularios | Los controles se entienden y pueden operarse sin ambigüedad |

### 4.5 Regresión

| ID | Cambio o área | Casos a repetir | Resultado esperado |
|---|---|---|---|
| PRG-001 | Bienes y catálogos | PF-012 a PF-020 | Altas, edición, filtros, claves y estados siguen funcionando |
| PRG-002 | Resguardos | PF-021 a PF-024, PI-001 | Custodia vigente, cierre e historial permanecen consistentes |
| PRG-003 | Traspasos | PF-027 a PF-030, PI-002 | No se rompen estados, autorizaciones, entrega, recepción ni cancelación |
| PRG-004 | Seguridad | PF-001 a PF-008, PSEG-001 a PSEG-006 | Roles, sesiones, CSRF y auditoría conservan su comportamiento |
| PRG-005 | Documentos y reportes | PF-031 a PF-037, PI-003 y PNF-007 | PDF, evidencia, versiones y exportaciones siguen abriendo y filtrando correctamente |

### 4.6 Aceptación del usuario

| ID | Proceso | Participante | Criterio de aceptación | Evidencia |
|---|---|---|---|---|
| PA-001 | Consultar inventario | Responsable de TI o inventario | Localiza bienes por identificadores y comprende su detalle | Acta firmada y captura |
| PA-002 | Registrar y reasignar bien | Responsable de inventario | Completa el flujo sin asistencia técnica y confirma el historial | Acta, captura y registro |
| PA-003 | Tramitar traspaso | Responsable autorizado | Comprende estados, documentación, entrega y recepción | Acta y expediente |
| PA-004 | Consultar documentos y reportes | Responsable de TI | Descarga documentos y reportes con datos filtrados | Acta y archivos generados |
| PA-005 | Administrar usuarios y permisos | Administrador institucional | Confirma que cada rol puede hacer sólo lo autorizado | Acta y matriz de permisos |

## 5. Datos mínimos y variantes

Preparar un conjunto de datos controlado con: un Administrador, un Capturista y un Consultor; dos unidades administrativas relacionadas jerárquicamente; dos resguardantes; un bien activo con custodia vigente; un bien sin custodia; un bien desactivado; un traspaso entre unidades; un traspaso en la misma unidad; documentos PDF válidos, inválidos y una segunda versión; y registros suficientes para probar filtros vacíos y múltiples resultados.

En cada alta o edición repetir, cuando aplique, estas variantes: datos válidos, campos obligatorios vacíos, espacios al inicio/final, longitud máxima, longitud excedida, duplicado, ID inexistente, catálogo inactivo, usuario sin permiso, token CSRF inválido, doble envío y cancelación a mitad del flujo.

## 6. Evidencia y cierre

Cada caso debe guardar su evidencia con el mismo ID, por ejemplo `PF-016-01.png`, `PF-016-resultado.txt` o `PF-016-consulta.sql`. Para reportes y documentos conservar el archivo descargado. Para seguridad conservar respuesta HTTP o captura, evento de auditoría y consulta que demuestre que no hubo modificación.

El informe final debe incluir totales por tipo y estado, requisitos cubiertos, incidencias abiertas, casos bloqueados por ambiente, fecha de repetición de fallas y firma de aceptación. No se debe presentar como resultado obtenido ningún ejemplo que sólo pertenezca al formato o a la investigación.
