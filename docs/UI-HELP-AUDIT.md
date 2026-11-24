# Auditoría de ayudas contextuales

Fecha de normalización: 2026-11-10

Este registro documenta los elementos que recibieron una ayuda contextual y los
que fueron revisados sin agregar icono, para distinguir una decisión de diseño
de una omisión.

## Convención aplicada

- `question` (`?`): cómo llenar o utilizar un control.
- `info` (`i`): significado de un dato, estado o documento.
- `tip` (bombilla): consejo opcional que no bloquea la operación.
- `warning` (`!`): advertencia contextual complementaria; las restricciones que bloquean siguen siendo visibles.
- Advertencia visible: restricciones administrativas, requisitos y consecuencias.
- Error junto al campo o alerta visible: validaciones y fallos de operación.
- Confirmación explícita: cancelaciones, bajas o acciones irreversibles.

## Elementos con ayuda contextual

| Ruta | Elemento | Tipo | Motivo |
|---|---|---|---|
| `/identificar` | Escanear código QR | `question` | Explica cómo utilizar la cámara. |
| `/identificar` | Buscar por identificador | `question` | Explica qué identificadores acepta el sistema. |
| `/bienes/registrar` | Búsqueda de unidad administrativa | `info` | Aclara qué registros aparecen en la búsqueda. |
| `/traspasos/crear` | Unidad administrativa destino | `question` | Explica cómo seleccionar el destino. |
| `/traspasos/crear` | Resguardante destino | `info` | Aclara que solo aparecen resguardantes activos. |
| `/traspasos/crear` | Oficio de autorización | `question` | Explica el tipo de archivo y tamaño. La ausencia se comunica con validación visible. |
| `/traspasos/crear` | Bienes y observaciones | `question` | Explica qué información debe capturarse por bien. |
| `/traspasos/detalle` | Estado del expediente | `info` | Explica el significado del estado actual. |
| `/traspasos/detalle` | Oficio de autorización | `info` | Explica el propósito del documento; las incidencias siguen visibles. |
| `/traspasos/detalle` | Evidencia firmada | `question` | Explica el flujo de carga y validación. |

## Elementos revisados sin agregar icono

| Elemento | Decisión |
|---|---|
| `numero_oficio` y `fecha_oficio` | Son autoexplicativos y conservan etiqueta visible. |
| Observaciones generales | Campo opcional con etiqueta y placeholder claros. |
| Resguardante actual | Conserva descripción accesible asociada al control; no se duplica con un icono. |
| Guardar, Cancelar, Ver, Descargar y Editar | El texto e icono ya describen la acción. |
| Sidebar y menú superior | Sus títulos son navegación, no ayuda de formularios. |
| Paginación | Sus títulos son etiquetas de navegación accesibles. |
| Estados de documentos y evidencias | Se mantienen como badges y alertas, no dentro de un tooltip. |
| Errores de validación | Se mantienen visibles junto al campo o en alerta general. |
| Campos de catálogos con nombres evidentes | No se agrega iconografía por saturación visual. |

## Requisito crítico

En `/traspasos/crear`, el tooltip del oficio explica qué documento cargar. Si el
oficio es obligatorio y falta, la validación debe mostrar una advertencia visible
y asociada al campo. El tooltip nunca sustituye esa advertencia.

## Normalización visual aplicada

El componente usa una zona interactiva transparente y un icono Font Awesome de
16 px, sin un círculo o borde adicional. Los controles heredados de Traspasos se
adaptan al mismo componente visual mediante `system-ui.js` para evitar duplicar
estructuras durante la transición. Los tooltips usan fondo claro, texto oscuro,
borde tenue, ancho máximo común y se montan en `body` para evitar recortes.
