from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.section import WD_ORIENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.enum.style import WD_STYLE_TYPE
from pathlib import Path

OUT = Path('docs/Formato_Formal_de_Pruebas_BienesInformaticos1.docx')
MAROON = '751740'
LIGHT = 'F4EAF0'
GRAY = 'D9D9D9'
BLACK = '000000'

def set_cell_shading(cell, fill):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = tcPr.find(qn('w:shd'))
    if shd is None:
        shd = OxmlElement('w:shd')
        tcPr.append(shd)
    shd.set(qn('w:fill'), fill)

def set_cell_border(cell, color=GRAY, size='6'):
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    borders = tcPr.first_child_found_in('w:tcBorders')
    if borders is None:
        borders = OxmlElement('w:tcBorders')
        tcPr.append(borders)
    for edge in ('top', 'left', 'bottom', 'right', 'insideH', 'insideV'):
        tag = 'w:' + edge
        element = borders.find(qn(tag))
        if element is None:
            element = OxmlElement(tag)
            borders.append(element)
        element.set(qn('w:val'), 'single')
        element.set(qn('w:sz'), size)
        element.set(qn('w:space'), '0')
        element.set(qn('w:color'), color)

def set_cell_margins(cell, top=90, start=100, bottom=90, end=100):
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    tcMar = tcPr.first_child_found_in('w:tcMar')
    if tcMar is None:
        tcMar = OxmlElement('w:tcMar')
        tcPr.append(tcMar)
    for m, v in [('top', top), ('start', start), ('bottom', bottom), ('end', end)]:
        node = tcMar.find(qn('w:' + m))
        if node is None:
            node = OxmlElement('w:' + m)
            tcMar.append(node)
        node.set(qn('w:w'), str(v))
        node.set(qn('w:type'), 'dxa')

def set_repeat_table_header(row):
    trPr = row._tr.get_or_add_trPr()
    tblHeader = OxmlElement('w:tblHeader')
    tblHeader.set(qn('w:val'), 'true')
    trPr.append(tblHeader)

def set_keep_with_next(paragraph):
    pPr = paragraph._p.get_or_add_pPr()
    keep = OxmlElement('w:keepNext')
    pPr.append(keep)

def style_run(run, size=9, bold=False, color=BLACK, font='Aptos'):
    run.font.name = font
    run._element.get_or_add_rPr().rFonts.set(qn('w:ascii'), font)
    run._element.get_or_add_rPr().rFonts.set(qn('w:hAnsi'), font)
    run.font.size = Pt(size)
    run.bold = bold
    run.font.color.rgb = RGBColor.from_string(color)

def add_heading(doc, text, level=1):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(10 if level == 1 else 6)
    p.paragraph_format.space_after = Pt(4)
    p.paragraph_format.keep_with_next = True
    pPr = p._p.get_or_add_pPr()
    shd = OxmlElement('w:shd')
    shd.set(qn('w:fill'), MAROON)
    pPr.append(shd)
    pPr.append(OxmlElement('w:keepNext'))
    r = p.add_run(text)
    style_run(r, size=12 if level == 1 else 10, bold=True, color='FFFFFF')
    return p

def add_para(doc, text='', bold_lead=None):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(4)
    p.paragraph_format.line_spacing = 1.05
    if bold_lead and text.startswith(bold_lead):
        style_run(p.add_run(bold_lead), bold=True, size=9)
        style_run(p.add_run(text[len(bold_lead):]), size=9)
    else:
        style_run(p.add_run(text), size=9)
    return p

def add_table(doc, headers, rows, widths=None, font_size=7.5):
    table = doc.add_table(rows=1, cols=len(headers))
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    hdr = table.rows[0]
    set_repeat_table_header(hdr)
    for i, h in enumerate(headers):
        c = hdr.cells[i]
        set_cell_shading(c, MAROON)
        set_cell_border(c)
        set_cell_margins(c)
        c.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
        if widths:
            c.width = Inches(widths[i])
        p = c.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        r = p.add_run(h)
        style_run(r, size=font_size, bold=True, color='FFFFFF')
    for ri, row in enumerate(rows):
        cells = table.add_row().cells
        for i, value in enumerate(row):
            c = cells[i]
            set_cell_shading(c, 'FFFFFF' if ri % 2 == 0 else LIGHT)
            set_cell_border(c)
            set_cell_margins(c)
            c.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
            if widths:
                c.width = Inches(widths[i])
            p = c.paragraphs[0]
            p.paragraph_format.space_after = Pt(0)
            p.alignment = WD_ALIGN_PARAGRAPH.LEFT if i not in (0, len(row)-1) else WD_ALIGN_PARAGRAPH.CENTER
            r = p.add_run(str(value))
            style_run(r, size=font_size, color=BLACK)
    return table

def add_form_table(doc, fields, value='[Completar]'):
    rows = [(f, value) for f in fields]
    return add_table(doc, ['Campo', 'Registro'], rows, widths=[2.0, 7.6], font_size=8)

functional = [
('PF-001','RF-001','Acceso','Inicio de sesión válido e inválido','Acceso válido; credenciales inválidas rechazadas','Alta'),
('PF-002','RF-002','Acceso','Cierre de sesión','Sesión invalidada y rutas privadas protegidas','Alta'),
('PF-003','RF-003','Usuarios','Registrar, consultar y modificar usuario','Cambios persistentes','Alta'),
('PF-004','RF-004','Usuarios','Activar y desactivar cuenta','Cuenta desactivada sin acceso','Media'),
('PF-005','RF-005','Seguridad','Crear y modificar rol','Rol disponible','Alta'),
('PF-006','RF-006','Seguridad','Asignar permisos y roles','Permisos efectivos','Alta'),
('PF-007','RF-007','Seguridad','Acción protegida por URL directa','Operación denegada en backend','Alta'),
('PF-008','RF-008 / RF-040','Auditoría','Consultar operaciones','Usuario, acción y fecha visibles','Alta'),
('PF-009','RF-009','Catálogos','CRUD de unidad administrativa','Datos persistentes','Alta'),
('PF-010','RF-010','Catálogos','Jerarquía padre-hija','Relación conservada','Alta'),
('PF-011','RF-011','Catálogos','Desactivar unidad con historial','Historial conservado','Media'),
('PF-012','RF-012','Catálogos','Consultar catálogos','Registros correctos','Alta'),
('PF-013','RF-013','Catálogos','Alta con obligatorios, duplicado e inválido','Validación correcta','Alta'),
('PF-014','RF-014','Catálogos','Editar elemento existente','Cambio persistente','Alta'),
('PF-015','RF-015','Catálogos','Activar y desactivar elemento usado','Restricciones respetadas','Media'),
('PF-016','RF-016','Bienes','Registrar bien completo','Bien, clave, QR, resguardo y movimiento','Alta'),
('PF-017','RF-017','Bienes','Editar bien','Mismo registro actualizado','Alta'),
('PF-018','RF-018','Inventario','Buscar por identificadores y texto','Resultados correctos','Alta'),
('PF-019','RF-019','Bienes','Actualizar estado físico u operativo','Estado válido persistente','Alta'),
('PF-020','RF-020','Bienes','Generar claves en dos altas','Claves únicas','Media'),
('PF-021','RF-021','Resguardos','Asociar bien, unidad y responsable','Custodia vigente vinculada','Alta'),
('PF-022','RF-022','Resguardos','Consultar custodia','Bien, responsable y unidad visibles','Alta'),
('PF-023','RF-023','Resguardos','Cambiar resguardante','Anterior cerrada y nueva creada','Alta'),
('PF-024','RF-024','Historial','Consultar historial de cambios','Antecedentes completos','Media'),
('PF-025','RF-025','Identificación','Generar código QR','QR único y recuperable','Alta'),
('PF-026','RF-018 / RF-025 / RNF-004','Identificación','Lectura QR y búsqueda manual','Mismo bien recuperado','Alta'),
('PF-027','RF-027','Traspasos','Crear traspaso entre y dentro de unidades','Expediente completo','Alta'),
('PF-028','RF-028','Traspasos','Validar con documentación completa/incompleta','Transición controlada','Alta'),
('PF-029','RF-029','Traspasos','Rechazar y cancelar','Estados y autorización respetados','Alta'),
('PF-030','RF-030','Traspasos','Registrar entrega y recepción','Fechas, responsables y estado correctos','Alta'),
('PF-031','RF-031','Documentos','Generar resguardo, traspaso y baja','Documentos válidos','Alta'),
('PF-032','RF-032','Documentos','Visualizar y descargar evidencia','Archivo y permiso correctos','Alta'),
('PF-033','RF-033','Documentos','Versionar evidencia','Versiones, hash y relación conservados','Media'),
('PF-034','RF-034','Bienes','Desactivar bien con/sin custodia','Baja lógica y confirmación','Alta'),
('PF-035','RF-035','Resguardos','Cerrar resguardo','Cierre registrado','Media'),
('PF-036','RF-036','Reportes','Exportar inventario filtrado a PDF','PDF válido y filtrado','Alta'),
('PF-037','RF-036 / RNF-009','Reportes','Exportar inventario filtrado a Excel','XLSX válido y filtrado','Alta'),
('PF-038','RF-037','Perfil','Consultar perfil propio','Datos propios visibles','Media'),
('PF-039','RF-038','Perfil','Modificar campos autorizados','Sólo campos autorizados cambian','Media'),
]
integration = [
('PI-001','RF-016 / RF-020 / RF-021 / RF-024','Registro inicial','Alta de bien con resguardante','Relaciones y movimiento sincronizados','Alta'),
('PI-002','RF-023 / RF-024 / RF-027 / RF-030','Traspaso completo','Crear, validar, entregar y recibir','Estado, custodia y expediente consistentes','Alta'),
('PI-003','RF-028 / RF-031 / RF-032 / RF-033','Documentación','Validar con evidencia versionada','Sólo se valida con documentos requeridos','Alta'),
('PI-004','RF-018 / RF-019 / RF-034 / RF-036','Inventario y reportes','Filtrar, cambiar estado y exportar','Reporte refleja consulta real','Alta'),
('PS-001','RF-001 a RF-040','Sistema','Recorrido con los tres roles','Flujo general y alcance correctos','Alta'),
]
security = [
('PSEG-001','RF-001 / RF-002 / RNF-011','Sin sesión','Ruta privada y sesión cerrada','Acceso denegado','Alta'),
('PSEG-002','RF-006 / RF-007 / RNF-003','Permiso insuficiente','URL y POST administrativos','Denegación sin modificación','Alta'),
('PSEG-003','RNF-001','CSRF','Ausente, alterado y expirado','Solicitud rechazada','Alta'),
('PSEG-004','RNF-010','Contraseñas','Revisar almacenamiento y recuperación','Sólo hashes y tokens no reversibles','Alta'),
('PSEG-005','RNF-011','Sesiones','Regenerar, invalidar y revocar','Credenciales anteriores inoperantes','Alta'),
('PSEG-006','RF-008 / RF-040','Auditoría','Operación permitida, denegada y fallida','Eventos sin secretos','Alta'),
('PSEG-007','RNF-002 / RNF-003','Integridad','IDs inválidos y error transaccional','Rollback sin huérfanos','Alta'),
]
nonfunctional = [
('PNF-001','RNF-002','Integridad','Comparar claves, conteos y relaciones','Sin huérfanos ni duplicados','Alta'),
('PNF-002','RNF-004','QR','Leer QR en dispositivo autorizado','Referencia exacta','Alta'),
('PNF-003','RNF-005','Responsive','Escritorio, tableta y móvil','Sin desbordamiento','Media'),
('PNF-004','RNF-006','Usabilidad','Tareas con usuario responsable','Mensajes comprensibles','Media'),
('PNF-005','RNF-007','Mantenibilidad','Revisar MVC y servicios','Separación respetada','Media'),
('PNF-006','RNF-008','Reutilización','Añadir criterio o formato','Sin duplicación innecesaria','Media'),
('PNF-007','RNF-009','Compatibilidad de archivos','Abrir PDF y XLSX','Formato válido y legible','Media'),
('PNF-008','RNF-002','Rendimiento','Medir búsquedas, detalle y exportación','Registrar medición sin límite inventado','Media'),
('PNF-009','RNF-002','Recuperación','Restaurar respaldo de prueba','Datos íntegros','Media'),
('PNF-010','RNF-005','Navegadores','Chrome, Edge y Firefox','Resultado equivalente','Media'),
('PNF-011','RNF-006','Accesibilidad básica','Etiquetas, foco, contraste y mensajes','Controles comprensibles','Media'),
]
regression = [
('PRG-001','RF-012 a RF-020','Bienes y catálogos','Repetir altas, edición, filtros y estados','Sin regresiones','Alta'),
('PRG-002','RF-021 a RF-024','Resguardos','Repetir custodia, cierre e historial','Sin regresiones','Alta'),
('PRG-003','RF-027 a RF-030','Traspasos','Repetir estados, entrega, recepción y cancelación','Sin regresiones','Alta'),
('PRG-004','RF-001 a RF-008 / RNF-001 / RNF-011','Seguridad','Repetir roles, sesiones, CSRF y auditoría','Sin regresiones','Alta'),
('PRG-005','RF-031 a RF-036 / RNF-009','Documentos y reportes','Repetir documentos, versiones y exportaciones','Sin regresiones','Alta'),
]
acceptance = [
('PA-001','RF-018 / RF-022','Inventario','Responsable localiza y comprende un bien','Conforme del participante','Alta'),
('PA-002','RF-016 / RF-023 / RF-024','Registro y reasignación','Responsable completa el flujo','Conforme del participante','Alta'),
('PA-003','RF-027 a RF-030','Traspaso','Responsable comprende estados y documentos','Conforme del participante','Alta'),
('PA-004','RF-031 a RF-036','Documentos y reportes','Responsable descarga información correcta','Conforme del participante','Alta'),
('PA-005','RF-003 a RF-007','Usuarios y permisos','Administrador confirma alcance por rol','Conforme del participante','Alta'),
]

doc = Document()
sec = doc.sections[0]
sec.orientation = WD_ORIENT.LANDSCAPE
sec.page_width, sec.page_height = Inches(11), Inches(8.5)
sec.top_margin = Inches(0.55); sec.bottom_margin = Inches(0.55)
sec.left_margin = Inches(0.55); sec.right_margin = Inches(0.55)

styles = doc.styles
styles['Normal'].font.name = 'Aptos'; styles['Normal'].font.size = Pt(9)
for style_name in ('Title','Heading 1','Heading 2'):
    styles[style_name].font.name = 'Aptos'; styles[style_name].font.color.rgb = RGBColor.from_string(BLACK)

title = doc.add_paragraph()
title.alignment = WD_ALIGN_PARAGRAPH.CENTER
title.paragraph_format.space_after = Pt(4)
tp = title._p.get_or_add_pPr(); tshd = OxmlElement('w:shd'); tshd.set(qn('w:fill'), MAROON); tp.append(tshd)
r = title.add_run('FORMATO DE DOCUMENTACIÓN DE PRUEBAS')
style_run(r, size=18, bold=True, color='FFFFFF')
sub = doc.add_paragraph(); sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
style_run(sub.add_run('Sistema de Identificación y Gestión Interna de Bienes Informáticos'), size=11, bold=True, color=MAROON)

add_table(doc, ['Campo', 'Información'], [
    ('Proyecto','BienesInformaticos1'), ('Versión del documento','[Completar]'), ('Fecha de elaboración','[Completar]'),
    ('Elaboró','[Completar]'), ('Revisó','[Completar]'), ('Autorizó','[Completar]'),
], widths=[2.2, 7.4], font_size=9)

add_heading(doc, '1. Control del documento')
add_para(doc, 'Este documento contiene la matriz maestra de pruebas y los formatos para registrar la ejecución de cada tipo de prueba. Los campos entre corchetes deben completarse con datos del ambiente autorizado y evidencia verificable.')
add_table(doc, ['Versión', 'Fecha', 'Descripción del cambio', 'Responsable', 'Aprobación'], [('[Completar]','[Completar]','[Completar]','[Completar]','[Completar]')], widths=[1.0,1.2,3.4,1.7,1.8], font_size=8)

add_heading(doc, '2. Alcance y criterios')
add_para(doc, 'El alcance incluye acceso, usuarios, permisos, catálogos, inventario, resguardos, identificación QR, traspasos, documentos, reportes, auditoría, sesiones, recuperación y compatibilidad. Se excluyen la baja patrimonial oficial, bienes inmuebles y fotografías de equipos.')
add_table(doc, ['Criterio', 'Registro'], [
    ('Ambiente de prueba','[Servidor, base de datos, URL, navegador y versión]'),
    ('Datos de prueba','[Usuarios, roles, unidades, bienes, resguardos y documentos]'),
    ('Criterio de entrada','[Construcción instalada, base disponible y datos preparados]'),
    ('Criterio de salida','[Casos ejecutados, incidencias registradas y aceptación obtenida]'),
    ('Estados permitidos','No ejecutada / Aprobada / Fallida / Bloqueada / No aplica'),
], widths=[2.2, 7.4], font_size=8)

add_heading(doc, '3. Matriz maestra de pruebas')
add_para(doc, 'La matriz controla la cobertura. El detalle de ejecución se captura en el formato correspondiente de las secciones posteriores.')
headers = ['ID','Requisito','Módulo o proceso','Escenario','Resultado esperado','Prioridad','Estado']
def matrix_rows(items):
    return [(*x, 'No ejecutada') for x in items]
all_items = functional + integration + security + nonfunctional + regression + acceptance
add_table(doc, headers, matrix_rows(all_items), widths=[0.7,1.3,1.5,2.4,3.1,0.7,0.9], font_size=6.6)

formats = [
    ('4. Formato de prueba funcional', 'PF', ['ID','Requisito relacionado','Módulo y ruta','Funcionalidad','Objetivo','Precondiciones','Datos de entrada','Procedimiento','Resultado esperado','Resultado obtenido','Estado','Evidencia','Incidencia','Ejecutor y fecha']),
    ('5. Formato de prueba de integración y sistema', 'PI / PS', ['ID','Requisitos relacionados','Procesos involucrados','Precondiciones','Datos iniciales','Procedimiento de extremo a extremo','Resultado esperado','Resultado obtenido','Estado','Evidencia','Incidencia','Ejecutor y fecha']),
    ('6. Formato de prueba de seguridad', 'PSEG', ['ID','Requisito relacionado','Elemento evaluado','Rol o usuario','Precondiciones','Entrada o ataque controlado','Procedimiento','Resultado esperado','Resultado obtenido','Estado','Evidencia técnica','Incidencia','Ejecutor y fecha']),
    ('7. Formato de prueba no funcional', 'PNF', ['ID','Requisito relacionado','Característica','Objetivo','Condiciones de evaluación','Herramienta o dispositivo','Indicador','Criterio de aceptación','Resultado medido','Estado','Evidencia','Observaciones','Ejecutor y fecha']),
    ('8. Formato de prueba de regresión', 'PRG', ['ID','Cambio evaluado','Módulo afectado','Módulos relacionados','Casos repetidos','Precondiciones','Resultado esperado','Resultado obtenido','Estado','Evidencia','Incidencia','Ejecutor y fecha']),
    ('9. Formato de prueba de aceptación', 'PA', ['ID','Proceso evaluado','Participante','Objetivo','Criterio de aceptación','Actividad realizada','Resultado de evaluación','Observaciones','Dictamen','Fecha','Firma']),
    ('10. Registro de incidencias', 'INC', ['ID de incidencia','Caso relacionado','Fecha','Módulo','Descripción','Pasos para reproducir','Resultado esperado','Resultado observado','Severidad','Responsable','Corrección','Reprueba','Estado']),
]
for heading, prefix, fields in formats:
    doc.add_page_break()
    add_heading(doc, heading)
    add_para(doc, 'Usar una ficha por caso. Completar todos los campos aplicables y anexar la evidencia con el mismo identificador del caso.')
    add_form_table(doc, fields)

doc.add_page_break()
add_heading(doc, '11. Informe de resultados')
add_para(doc, 'Este resumen se completa después de ejecutar la matriz y cerrar o aceptar las incidencias.')
add_table(doc, ['Tipo','Total','Aprobadas','Fallidas','Bloqueadas','No ejecutadas','Observaciones'], [
    ('Funcionales','[ ]','[ ]','[ ]','[ ]','[ ]','[ ]'),('Integración y sistema','[ ]','[ ]','[ ]','[ ]','[ ]','[ ]'),
    ('Seguridad','[ ]','[ ]','[ ]','[ ]','[ ]','[ ]'),('No funcionales','[ ]','[ ]','[ ]','[ ]','[ ]','[ ]'),
    ('Regresión','[ ]','[ ]','[ ]','[ ]','[ ]','[ ]'),('Aceptación','[ ]','[ ]','[ ]','[ ]','[ ]','[ ]'),
], widths=[1.6,0.8,1.0,0.8,1.0,1.2,3.0], font_size=8)
add_form_table(doc, ['Conclusión general','Requisitos pendientes','Incidencias abiertas','Acciones requeridas','Dictamen final','Responsable','Fecha de cierre','Firma de autorización'])

for section in doc.sections:
    footer = section.footer
    p = footer.paragraphs[0]
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    style_run(p.add_run('BienesInformaticos1 | Formato formal de documentación de pruebas'), size=8, color='666666')

OUT.parent.mkdir(parents=True, exist_ok=True)
doc.save(OUT)
print(OUT.resolve())
