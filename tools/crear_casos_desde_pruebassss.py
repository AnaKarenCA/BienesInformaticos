from copy import deepcopy
from pathlib import Path
from docx import Document
from docx.shared import Pt
from docx.oxml.ns import qn

REFERENCE = Path(r'C:\Users\carmo\OneDrive\Escritorio\Pruebassss.docx')
OUTPUT = Path('docs/Casos_de_Prueba_Requisitos_Restantes.docx')

cases = [
('PF-002','RF-002','Alta','Acceso','Cierre de sesión','Cerrar la sesión activa e intentar volver a una ruta protegida.','Usuario autenticado.','La sesión se invalida y las rutas protegidas solicitan autenticación.','Comprobar que el cierre de sesión invalide las credenciales de sesión.'),
('PF-003','RF-003','Alta','Usuarios','Administración de cuentas','Registrar, consultar y modificar una cuenta de usuario.','Administrador autenticado con permiso de usuarios.','La cuenta se guarda, se consulta y sus datos editables se actualizan.','Comprobar la gestión de cuentas de usuario por el administrador.'),
('PF-004','RF-004','Media','Usuarios','Activación y desactivación de cuentas','Desactivar una cuenta e intentar iniciar sesión; después reactivarla.','Cuenta de prueba registrada.','La cuenta desactivada no accede y la cuenta reactivada puede operar.','Comprobar el control de estado de las cuentas.'),
('PF-005','RF-005','Alta','Seguridad','Administración de roles','Crear, consultar y modificar un rol.','Administrador autenticado.','El rol se conserva con los cambios realizados.','Comprobar la administración de roles.'),
('PF-006','RF-006','Alta','Seguridad','Asignación de permisos','Asignar permisos a un rol y asignar el rol a un usuario.','Rol, permisos y usuario de prueba existentes.','El usuario obtiene únicamente los permisos asignados.','Comprobar la relación entre roles, permisos y cuentas.'),
('PF-007','RF-007','Alta','Seguridad','Verificación de permisos','Intentar una operación protegida usando la URL o una solicitud directa.','Usuario sin el permiso requerido.','El backend deniega la operación y no modifica información.','Comprobar que la autorización no dependa sólo de la interfaz.'),
('PF-008','RF-008','Media','Auditoría','Consulta de operaciones','Ejecutar una operación y consultar la bitácora por usuario, acción y fecha.','Operaciones registradas en audit_log.','La consulta muestra los datos de auditoría correspondientes.','Comprobar la consulta de operaciones registradas.'),
('PF-009','RF-009','Alta','Catálogos','Unidades administrativas','Registrar, consultar y modificar una unidad administrativa.','Administrador con permiso de catálogos.','La unidad se conserva con sus datos actualizados.','Comprobar el mantenimiento de unidades administrativas.'),
('PF-010','RF-010','Alta','Catálogos','Jerarquía administrativa','Crear una unidad hija y consultar su relación con la unidad padre.','Unidad padre existente.','La relación jerárquica se muestra correctamente.','Comprobar la estructura padre-hija.'),
('PF-011','RF-011','Media','Catálogos','Estado de unidades','Desactivar una unidad relacionada con historial y consultar registros anteriores.','Unidad con relaciones históricas.','La unidad deja de estar disponible para nuevas operaciones y conserva el historial.','Comprobar la desactivación sin pérdida histórica.'),
('PF-012','RF-012','Alta','Catálogos','Consulta de catálogos','Consultar los catálogos utilizados en la gestión de bienes.','Catálogos con registros activos e inactivos.','El sistema muestra los registros y su estado correctamente.','Comprobar la consulta de catálogos.'),
('PF-013','RF-013','Alta','Catálogos','Alta de elementos','Registrar un elemento válido y repetirlo con datos incompletos o duplicados.','Datos válidos, campos vacíos y registro duplicado.','El válido se guarda; los inválidos se rechazan con mensaje comprensible.','Comprobar obligatorios, restricciones y duplicados.'),
('PF-014','RF-014','Alta','Catálogos','Edición de elementos','Modificar un elemento existente y consultarlo desde un formulario relacionado.','Elemento existente y permiso de edición.','El cambio persiste y se refleja en los selectores relacionados.','Comprobar la edición de catálogos.'),
('PF-015','RF-015','Media','Catálogos','Activación de elementos','Desactivar y reactivar un elemento que esté o no relacionado con bienes.','Elemento de catálogo con relaciones conocidas.','Se respetan las restricciones de uso y no se rompe el historial.','Comprobar la gestión de estado de catálogos.'),
('PF-016','RF-016','Alta','Bienes','Registro de bien','Registrar un bien con identificación, características, clasificación y unidad válidas.','Datos completos de un bien y catálogos activos.','El bien se registra con sus relaciones requeridas.','Comprobar el alta de bienes informáticos.'),
('PF-017','RF-017','Alta','Bienes','Edición de bien','Modificar datos editables de un bien registrado.','Bien existente y permiso de edición.','Se actualiza el mismo registro sin crear duplicados.','Comprobar la modificación de bienes.'),
('PF-018','RF-018','Alta','Inventario','Búsqueda de bienes','Buscar por clave interna, inventario, serie, NIC/CEA y texto manual.','Bienes con identificadores conocidos.','Se muestran los bienes coincidentes y se informa cuando no hay resultados.','Comprobar los criterios de búsqueda del inventario.'),
('PF-019','RF-019','Alta','Bienes','Estado físico u operativo','Actualizar el estado del bien mediante un valor definido.','Bien activo y catálogo de estados disponible.','El estado válido se guarda y se rechazan valores no permitidos.','Comprobar la actualización del estado del bien.'),
('PF-020','RF-020','Media','Bienes','Clave interna única','Registrar dos bienes y comparar sus claves internas.','Datos válidos para dos bienes.','Cada bien obtiene una clave interna distinta.','Comprobar la unicidad de la clave interna.'),
('PF-021','RF-021','Alta','Resguardos','Asociación de bienes','Asociar un bien con unidad administrativa y resguardante.','Bien, unidad y resguardante compatibles.','La custodia vigente queda vinculada correctamente.','Comprobar la asociación de bienes y responsables.'),
('PF-022','RF-022','Alta','Resguardos','Consulta de resguardos','Consultar un resguardo vigente e histórico.','Bien con resguardo y responsable relacionados.','Se muestran bien, responsable, unidad y estado de la custodia.','Comprobar la consulta de resguardos.'),
('PF-023','RF-023','Alta','Resguardos','Cambio de resguardante','Cambiar el responsable de un bien con custodia vigente.','Bien con resguardante actual y responsable destino.','Se cierra la asignación anterior y se registra la nueva.','Comprobar la reasignación conservando antecedentes.'),
('PF-024','RF-024','Media','Historial','Historial de resguardante','Consultar el historial después de un cambio de resguardante.','Bien con movimientos históricos.','Se muestran fechas, responsables y unidades anteriores y nuevas.','Comprobar el historial de cambios.'),
('PF-025','RF-025','Alta','Identificación','Generación de código QR','Generar o consultar el código QR de un bien.','Bien registrado.','El QR queda asociado individualmente al bien.','Comprobar la generación de identificación QR.'),
('PF-026','RF-026','Alta','Identificación','Lectura QR y búsqueda manual','Identificar un bien mediante QR y mediante búsqueda manual.','QR generado, cámara o lector disponible y datos del bien.','Ambos mecanismos recuperan el mismo bien.','Comprobar los mecanismos de identificación.'),
('PF-027','RF-027','Alta','Traspasos','Creación de traspaso','Crear un traspaso entre unidades o dentro de la misma unidad.','Bien con custodia, unidades y responsables válidos.','Se crea el expediente con origen, destino, responsables y motivo.','Comprobar la creación de traspasos.'),
('PF-028','RF-028','Alta','Traspasos','Validación de traspaso','Validar un traspaso con documentación completa y con documentación incompleta.','Expedientes en estado validable.','El completo avanza y el incompleto se rechaza con explicación.','Comprobar la validación documental.'),
('PF-029','RF-029','Alta','Traspasos','Rechazo y cancelación','Rechazar o cancelar un traspaso en estados permitidos y no permitidos.','Expedientes en diferentes estados y usuario autorizado.','Sólo se permiten transiciones autorizadas y se registra el motivo.','Comprobar el control de estados del traspaso.'),
('PF-030','RF-030','Alta','Traspasos','Entrega y recepción','Registrar la entrega y confirmar la recepción de bienes.','Traspaso autorizado y bienes incluidos.','Se registran responsables, fechas, estados y bienes involucrados.','Comprobar la entrega y recepción.'),
('PF-031','RF-031','Alta','Documentos','Generación documental','Generar documentos de resguardo, traspaso y baja.','Expedientes con datos vigentes.','Cada documento se genera con la información del expediente.','Comprobar la generación de documentos institucionales.'),
('PF-032','RF-032','Alta','Documentos','Visualización y descarga','Visualizar y descargar un documento asociado.','Documento almacenado y permiso de consulta.','El archivo se abre o descarga sin alteraciones.','Comprobar consulta y descarga documental.'),
('PF-033','RF-033','Media','Documentos','Versionado de evidencias','Cargar una nueva versión de una evidencia y consultar el historial.','Expediente con documento existente.','Se conservan versión, hash, tamaño, fecha y usuario de carga.','Comprobar el almacenamiento versionado.'),
('PF-034','RF-034','Alta','Bienes','Desactivación lógica','Desactivar un bien con y sin custodia activa.','Bienes en ambos escenarios.','Se solicita confirmación, se aplican restricciones y se conserva el historial.','Comprobar la baja lógica de bienes.'),
('PF-035','RF-035','Media','Resguardos','Cierre de resguardo','Cerrar un resguardo registrando fecha e información de cierre.','Resguardo vigente.','Se registra el cierre y deja de aparecer como vigente.','Comprobar el cierre de custodias.'),
('PF-036','RF-036','Alta','Reportes','Exportación PDF','Filtrar inventario y exportarlo a PDF.','Inventario con varios registros y filtros definidos.','El PDF contiene sólo los registros filtrados y abre correctamente.','Comprobar la exportación PDF.'),
('PF-037','RF-036','Alta','Reportes','Exportación Excel','Filtrar inventario y exportarlo a Excel.','Inventario con varios registros y filtros definidos.','El archivo XLSX contiene los mismos registros filtrados y es válido.','Comprobar la exportación Excel.'),
('PF-038','RF-037','Media','Perfil','Consulta de perfil','Consultar los datos propios del perfil con distintos roles.','Usuario autenticado.','El usuario sólo visualiza sus datos autorizados.','Comprobar la consulta del perfil.'),
('PF-039','RF-038','Media','Perfil','Edición de perfil','Modificar datos editables e intentar modificar datos protegidos.','Usuario autenticado y datos de perfil.','Sólo se actualizan los campos permitidos.','Comprobar la edición autorizada del perfil.'),
('PNF-001','RNF-001','Alta','Seguridad','Protección CSRF','Enviar solicitudes protegidas sin token, con token alterado y con token expirado.','Formularios POST y tokens de prueba.','Las solicitudes inválidas se rechazan sin modificar la base.','Comprobar la protección CSRF y su vigencia.'),
('PNF-002','RNF-002','Alta','Integridad','Integridad de información','Ejecutar operaciones relacionadas y provocar un error transaccional controlado.','Datos relacionados y operación reversible.','No quedan relaciones huérfanas ni cambios parciales.','Comprobar restricciones e integridad transaccional.'),
('PNF-003','RNF-003','Alta','Seguridad','Protección de registros','Intentar modificar registros con un usuario sin autorización.','Usuario sin permiso y registro existente.','La operación se deniega y el registro permanece íntegro.','Comprobar la protección contra modificación no autorizada.'),
('PNF-004','RNF-004','Alta','Compatibilidad','Compatibilidad QR','Leer un QR generado usando los mecanismos disponibles.','QR válido y dispositivo de lectura.','Se recupera la referencia exacta del bien.','Comprobar compatibilidad de los códigos QR.'),
('PNF-005','RNF-005','Media','Usabilidad','Diseño adaptable','Abrir los módulos definidos en escritorio, tableta y móvil.','Resoluciones y dispositivos de prueba.','No hay desbordamiento, superposición ni controles inaccesibles.','Comprobar adaptación responsive.'),
('PNF-006','RNF-006','Media','Usabilidad','Mensajes y formularios','Ejecutar altas inválidas y acciones de confirmación.','Formularios con datos válidos e inválidos.','Las etiquetas, validaciones y mensajes son comprensibles.','Comprobar la claridad de la interfaz.'),
('PNF-007','RNF-007','Media','Arquitectura','Separación MVC','Revisar controladores, modelos, vistas y servicios del flujo seleccionado.','Código fuente de la versión evaluada.','Cada responsabilidad está separada conforme a la arquitectura.','Comprobar la mantenibilidad estructural.'),
('PNF-008','RNF-008','Media','Arquitectura','Reutilización de lógica','Incorporar un criterio o formato en un módulo existente.','Módulo y cambio controlado.','El cambio no duplica innecesariamente la lógica.','Comprobar la reutilización de componentes.'),
('PNF-009','RNF-009','Media','Reportes','Formato PDF y Excel','Abrir los archivos generados en aplicaciones compatibles.','PDF y XLSX generados por el sistema.','Los archivos abren y conservan estructura, columnas y datos.','Comprobar compatibilidad de archivos.'),
('PNF-010','RNF-010','Alta','Seguridad','Hash de contraseñas','Revisar el almacenamiento de contraseñas y el flujo de recuperación.','Base de datos de prueba y cuenta controlada.','No existen contraseñas legibles ni tokens reversibles.','Comprobar el almacenamiento seguro de credenciales.'),
('PNF-011','RNF-011','Alta','Seguridad y sesiones','Regeneración e invalidación de sesiones','Regenerar, cerrar, revocar y volver a usar una sesión.','Cuenta autenticada y sesión de prueba.','Las credenciales anteriores no permiten operar.','Comprobar la seguridad del ciclo de vida de la sesión.'),
]

def set_cell(cell, value):
    cell.text = str(value)
    for p in cell.paragraphs:
        p.paragraph_format.space_after = Pt(0)
        for run in p.runs:
            run.font.name = 'Arial'
            run._element.get_or_add_rPr().rFonts.set(qn('w:ascii'), 'Arial')
            run._element.get_or_add_rPr().rFonts.set(qn('w:hAnsi'), 'Arial')
            run.font.size = Pt(8)

def remove_element(element):
    element.getparent().remove(element)

doc = Document(REFERENCE)
body = doc._body._body
tables = doc.tables
template = deepcopy(tables[1]._tbl)
remove_element(tables[1]._tbl)

# Remove the second title paragraph from the source template.
title_paragraphs = [p for p in doc.paragraphs if p.text.strip().startswith('Caso de Prueba')]
for p in title_paragraphs[1:]:
    remove_element(p._p)

def add_case(case):
    cid, rid, priority, module, scenario, description, pre, post, purpose = case
    p = doc.add_paragraph()
    p.paragraph_format.page_break_before = True
    p.alignment = 1
    run = p.add_run(f'Caso de Prueba. {cid}')
    run.bold = True
    run.font.name = 'Arial'
    run.font.size = Pt(12)
    tbl = deepcopy(template)
    body.append(tbl)
    t = doc.tables[-1]
    values = {
        0: 'Sistema de Identificación y Gestión Interna de Bienes Informáticos',
        1: rid, 2: priority, 3: module, 4: description,
        5: '[Completar]', 6: '[Completar]',
        7: pre, 8: post,
        9: 'Usar datos controlados. No registrar contraseñas reales en capturas o documentos.',
        10: '1.0', 11: purpose,
    }
    for row_index, value in values.items():
        set_cell(t.rows[row_index].cells[1], value)
    actions = [
        ('Abrir el módulo o pantalla correspondiente.', f'URL o ruta del módulo: [{module}]', f'Se muestra la opción o formulario de {scenario.lower()}.', '[Completar]', '[Completar]', '[Completar]'),
        ('Preparar o capturar los datos de prueba.', f'Datos: [{pre}]', 'El sistema permite capturar o seleccionar los datos requeridos.', '[Completar]', '[Completar]', '[Completar]'),
        ('Ejecutar la acción principal del caso.', f'Entradas definidas para {rid}.', f'El sistema ejecuta correctamente: {scenario.lower()}.', '[Completar]', '[Completar]', '[Completar]'),
        ('Verificar la información mostrada o persistida.', 'Consulta, mensaje o registro generado.', f'El resultado coincide con el requisito {rid}.', '[Completar]', '[Completar]', '[Completar]'),
        ('Repetir con una condición negativa, límite o rol diferente.', 'Dato inválido, permiso insuficiente o condición alternativa.', 'El sistema controla la condición y no produce cambios indebidos.', '[Completar]', '[Completar]', '[Completar]'),
        ('Registrar la evidencia y cerrar la prueba.', 'Captura, archivo, log o consulta de verificación.', 'La evidencia permite demostrar el resultado de la ejecución.', '[Completar]', '[Completar]', '[Completar]'),
    ]
    for i, action in enumerate(actions, start=13):
        for j, value in enumerate(action):
            set_cell(t.rows[i].cells[j], value)

for case in cases:
    add_case(case)

OUTPUT.parent.mkdir(parents=True, exist_ok=True)
doc.save(OUTPUT)
print(OUTPUT.resolve())
print(f'Casos incluidos: PF-001 + {len(cases)} casos adicionales')
