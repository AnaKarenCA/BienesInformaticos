from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.section import WD_ORIENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from pathlib import Path

OUT = Path('docs/Matriz_Requisitos_Funcionales_No_Funcionales.docx')
MAROON = '751740'
LIGHT = 'F4EAF0'
GRAY = 'D9D9D9'

def shade(cell, fill):
    tcPr = cell._tc.get_or_add_tcPr()
    el = tcPr.find(qn('w:shd'))
    if el is None:
        el = OxmlElement('w:shd'); tcPr.append(el)
    el.set(qn('w:fill'), fill)

def borders(cell, color=GRAY):
    tcPr = cell._tc.get_or_add_tcPr()
    bs = tcPr.first_child_found_in('w:tcBorders')
    if bs is None:
        bs = OxmlElement('w:tcBorders'); tcPr.append(bs)
    for edge in ('top','left','bottom','right','insideH','insideV'):
        e = bs.find(qn('w:'+edge))
        if e is None: e = OxmlElement('w:'+edge); bs.append(e)
        e.set(qn('w:val'),'single'); e.set(qn('w:sz'),'6'); e.set(qn('w:space'),'0'); e.set(qn('w:color'),color)

def margins(cell, top=75, start=80, bottom=75, end=80):
    tcPr = cell._tc.get_or_add_tcPr()
    m = tcPr.first_child_found_in('w:tcMar')
    if m is None: m = OxmlElement('w:tcMar'); tcPr.append(m)
    for name, val in [('top',top),('start',start),('bottom',bottom),('end',end)]:
        e = m.find(qn('w:'+name))
        if e is None: e = OxmlElement('w:'+name); m.append(e)
        e.set(qn('w:w'),str(val)); e.set(qn('w:type'),'dxa')

def repeat_header(row):
    trPr = row._tr.get_or_add_trPr(); e = OxmlElement('w:tblHeader'); e.set(qn('w:val'),'true'); trPr.append(e)

def run_style(run, size=7.2, bold=False, color='000000'):
    run.font.name = 'Aptos'
    run._element.get_or_add_rPr().rFonts.set(qn('w:ascii'),'Aptos')
    run._element.get_or_add_rPr().rFonts.set(qn('w:hAnsi'),'Aptos')
    run.font.size = Pt(size); run.bold = bold; run.font.color.rgb = RGBColor.from_string(color)

F = [
('RF-001','Inicio de sesión','El sistema deberá permitir que los usuarios registrados inicien sesión mediante sus credenciales de acceso.','Pendiente','Alta','Alto','Funcional'),
('RF-002','Cierre de sesión','El sistema deberá permitir cerrar la sesión activa, invalidando las credenciales de sesión correspondientes.','Pendiente','Alta','Alto','Funcional'),
('RF-003','Gestión de usuarios','El sistema deberá permitir al administrador registrar, consultar y modificar cuentas de usuario.','Pendiente','Alta','Alto','Funcional'),
('RF-004','Activación de cuentas','El sistema deberá permitir al administrador activar y desactivar cuentas de usuario.','Pendiente','Media','Medio','Funcional'),
('RF-005','Gestión de roles','El sistema deberá permitir al administrador crear, consultar y modificar roles de usuario.','Pendiente','Alta','Alto','Funcional'),
('RF-006','Asignación de permisos','El sistema deberá permitir asociar permisos a roles y asignar roles a cuentas de usuario.','Pendiente','Alta','Alto','Funcional'),
('RF-007','Autorización backend','El sistema deberá verificar permisos antes de ejecutar operaciones protegidas, incluidas solicitudes directas al servidor.','Pendiente','Alta','Alto','Funcional'),
('RF-008','Consulta de auditoría','El sistema deberá permitir consultar operaciones registradas, identificando usuario, acción y fecha.','Pendiente','Media','Medio','Funcional'),
('RF-009','Unidades administrativas','El sistema deberá permitir registrar, consultar y modificar unidades administrativas.','Pendiente','Alta','Alto','Funcional'),
('RF-010','Jerarquía administrativa','El sistema deberá permitir establecer relaciones jerárquicas entre unidades administrativas.','Pendiente','Alta','Alto','Funcional'),
('RF-011','Estado de unidades','El sistema deberá permitir activar o desactivar unidades administrativas conservando relaciones históricas.','Pendiente','Media','Medio','Funcional'),
('RF-012','Consulta de catálogos','El sistema deberá permitir consultar registros de los catálogos utilizados en la gestión de bienes.','Pendiente','Alta','Alto','Funcional'),
('RF-013','Alta de catálogos','El sistema deberá permitir registrar elementos en catálogos validando datos obligatorios y restricciones.','Pendiente','Alta','Alto','Funcional'),
('RF-014','Edición de catálogos','El sistema deberá permitir modificar datos de elementos existentes en catálogos.','Pendiente','Alta','Alto','Funcional'),
('RF-015','Estado de catálogos','El sistema deberá permitir activar o desactivar elementos de catálogos respetando restricciones de uso.','Pendiente','Media','Medio','Funcional'),
('RF-016','Registro de bienes','El sistema deberá permitir registrar bienes mediante identificación, características, clasificación y unidad administrativa.','Pendiente','Alta','Alto','Funcional'),
('RF-017','Edición de bienes','El sistema deberá permitir modificar datos editables de bienes registrados.','Pendiente','Alta','Alto','Funcional'),
('RF-018','Búsqueda de bienes','El sistema deberá permitir buscar bienes mediante sus identificadores y características, incluyendo clave interna, inventario, serie, NIC/CEA y búsqueda manual.','Pendiente','Alta','Alto','Funcional'),
('RF-019','Estado del bien','El sistema deberá permitir actualizar el estado físico u operativo mediante valores definidos.','Pendiente','Alta','Alto','Funcional'),
('RF-020','Clave interna única','El sistema deberá generar una clave interna única para cada bien registrado.','Pendiente','Media','Medio','Funcional'),
('RF-021','Asignación de bienes','El sistema deberá permitir asociar bienes con unidades administrativas y resguardantes.','Pendiente','Alta','Alto','Funcional'),
('RF-022','Consulta de resguardos','El sistema deberá permitir consultar resguardos incluyendo bienes, responsables y unidades relacionadas.','Pendiente','Alta','Alto','Funcional'),
('RF-023','Cambio de resguardante','El sistema deberá permitir registrar cambios de resguardante conservando asignaciones anteriores.','Pendiente','Alta','Alto','Funcional'),
('RF-024','Historial de resguardos','El sistema deberá permitir consultar el historial de cambios de resguardante de cada bien.','Pendiente','Media','Medio','Funcional'),
('RF-025','Generación de QR','El sistema deberá generar códigos QR asociados individualmente con los bienes registrados para permitir su identificación.','Pendiente','Alta','Alto','Funcional'),
('RF-026','Lectura e identificación QR','El sistema deberá permitir identificar bienes mediante lectura QR y búsqueda manual por sus identificadores.','Pendiente','Alta','Alto','Funcional'),
('RF-027','Creación de traspasos','El sistema deberá permitir crear traspasos entre unidades o áreas especificando origen, destino, responsables y motivo.','Pendiente','Alta','Alto','Funcional'),
('RF-028','Validación de traspasos','El sistema deberá permitir validar traspasos y documentación correspondiente.','Pendiente','Alta','Alto','Funcional'),
('RF-029','Rechazo y cancelación','El sistema deberá permitir rechazar o cancelar traspasos según estado y autorización.','Pendiente','Alta','Alto','Funcional'),
('RF-030','Entrega y recepción','El sistema deberá permitir registrar entrega y recepción de bienes involucrados.','Pendiente','Alta','Alto','Funcional'),
('RF-031','Generación documental','El sistema deberá generar documentos de resguardo, traspaso y baja.','Pendiente','Alta','Alto','Funcional'),
('RF-032','Consulta documental','El sistema deberá permitir visualizar y descargar documentos asociados a bienes y movimientos.','Pendiente','Alta','Alto','Funcional'),
('RF-033','Versionado de evidencias','El sistema deberá almacenar y consultar evidencias relacionadas con movimientos y sus versiones.','Pendiente','Media','Medio','Funcional'),
('RF-034','Desactivación de bienes','El sistema deberá permitir desactivar bienes previa confirmación y conforme a restricciones de asignación.','Pendiente','Alta','Alto','Funcional'),
('RF-035','Cierre de resguardo','El sistema deberá permitir cerrar un resguardo registrando fecha e información del cierre.','Pendiente','Media','Medio','Funcional'),
('RF-036','Exportación de inventario','El sistema deberá permitir exportar inventario en PDF y Excel considerando los criterios de consulta.','Pendiente','Alta','Alto','Funcional'),
('RF-037','Consulta de perfil','El sistema deberá permitir al usuario consultar los datos de su perfil.','Pendiente','Media','Medio','Funcional'),
('RF-038','Edición de perfil','El sistema deberá permitir modificar datos del perfil autorizados para edición.','Pendiente','Media','Medio','Funcional'),
]
NF = [
('RNF-001','Protección CSRF','El sistema deberá implementar protección CSRF en solicitudes protegidas. La vigencia del token será de 7,200 segundos, equivalente a dos horas.','Pendiente','Alta','Alto','No funcional'),
('RNF-002','Integridad de información','La información de bienes, resguardos, movimientos y documentos deberá mantener integridad mediante restricciones y transacciones.','Pendiente','Alta','Alto','No funcional'),
('RNF-003','Integridad y autorización','Los registros deberán conservarse íntegros y no ser modificables por usuarios no autorizados.','Pendiente','Alta','Alto','No funcional'),
('RNF-004','Compatibilidad QR','Los códigos QR deberán ser compatibles con los mecanismos de lectura y recuperar la referencia del bien.','Pendiente','Alta','Alto','No funcional'),
('RNF-005','Diseño adaptable','Las interfaces deberán adaptarse a escritorios, tabletas y móviles definidos para las pruebas.','Pendiente','Media','Medio','No funcional'),
('RNF-006','Usabilidad de interfaz','Formularios e interfaces deberán presentar etiquetas, validaciones, notificaciones y confirmaciones comprensibles.','Pendiente','Media','Medio','No funcional'),
('RNF-007','Arquitectura MVC','La arquitectura deberá separar controladores, modelos, vistas y servicios.','Pendiente','Media','Medio','No funcional'),
('RNF-008','Reutilización de lógica','La estructura permitirá incorporar formatos y criterios sin duplicar innecesariamente la lógica.','Pendiente','Media','Medio','No funcional'),
('RNF-009','Formato de archivos','Los PDF y Excel generados deberán cumplir estructura y formato para abrirse en aplicaciones compatibles.','Pendiente','Media','Medio','No funcional'),
('RNF-010','Hash de contraseñas','Las contraseñas deberán almacenarse mediante algoritmos de hash seguros y nunca como texto legible.','Pendiente','Alta','Alto','No funcional'),
('RNF-011','Seguridad de sesiones','Las sesiones deberán contar con regeneración, invalidación y revocación conforme a las reglas de seguridad; no se confundirá su vigencia con la del token CSRF.','Pendiente','Alta','Alto','No funcional'),
]

doc = Document()
s = doc.sections[0]; s.orientation = WD_ORIENT.LANDSCAPE; s.page_width = Inches(11); s.page_height = Inches(8.5)
s.top_margin = Inches(.5); s.bottom_margin = Inches(.5); s.left_margin = Inches(.45); s.right_margin = Inches(.45)

title = doc.add_paragraph(); title.alignment = WD_ALIGN_PARAGRAPH.CENTER
pPr = title._p.get_or_add_pPr(); sh = OxmlElement('w:shd'); sh.set(qn('w:fill'), MAROON); pPr.append(sh)
r = title.add_run('MATRIZ DE REQUISITOS FUNCIONALES Y NO FUNCIONALES'); run_style(r, 16, True, 'FFFFFF')
sub = doc.add_paragraph(); sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
run_style(sub.add_run('Proyecto BienesInformaticos1'), 10, True, MAROON)

info = doc.add_table(rows=2, cols=4); info.alignment = WD_TABLE_ALIGNMENT.CENTER; info.autofit = False
for row in info.rows:
    for c in row.cells: borders(c); margins(c)
for i, h in enumerate(['Documento','Versión','Fecha','Responsable']):
    shade(info.rows[0].cells[i], MAROON); run_style(info.rows[0].cells[i].paragraphs[0].add_run(h), 8, True, 'FFFFFF')
    info.rows[0].cells[i].paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER
    run_style(info.rows[1].cells[i].paragraphs[0].add_run('[Completar]'), 8)
    info.rows[1].cells[i].paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER

p = doc.add_paragraph(); p.paragraph_format.space_before = Pt(6); p.paragraph_format.space_after = Pt(4)
run_style(p.add_run('Criterio de riesgo: '), 8, True)
run_style(p.add_run('Alto para requisitos de prioridad Alta y Medio para requisitos de prioridad Media. Esta clasificación puede ajustarse durante la revisión institucional.'), 8)

headers = ['Num_req','Nom_corto','Descripción','Estado','Prioridad','Nivel_riesgo','Tipo_req']
table = doc.add_table(rows=2, cols=7); table.alignment = WD_TABLE_ALIGNMENT.CENTER; table.autofit = False
widths = [0.75,1.45,5.25,0.85,0.85,0.95,1.0]
for i,w in enumerate(widths):
    table.rows[0].cells[i].width=Inches(w); table.rows[1].cells[i].width=Inches(w)
merged = table.rows[0].cells[0]
for c in table.rows[0].cells[1:]: merged = merged.merge(c)
shade(table.rows[0].cells[0], MAROON); borders(table.rows[0].cells[0]); margins(table.rows[0].cells[0])
table.rows[0].cells[0].paragraphs[0].alignment = WD_ALIGN_PARAGRAPH.CENTER
run_style(table.rows[0].cells[0].paragraphs[0].add_run('LISTA DE REQUISITOS FUNCIONALES Y NO FUNCIONALES'), 9, True, 'FFFFFF')
repeat_header(table.rows[1])
for i,h in enumerate(headers):
    c=table.rows[1].cells[i]; shade(c,MAROON); borders(c); margins(c); c.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
    c.paragraphs[0].alignment=WD_ALIGN_PARAGRAPH.CENTER; run_style(c.paragraphs[0].add_run(h), 7.5, True, 'FFFFFF')

for ri,row in enumerate(F+NF):
    cells = table.add_row().cells
    for i,val in enumerate(row):
        c=cells[i]; shade(c,'FFFFFF' if ri%2==0 else LIGHT); borders(c); margins(c); c.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
        c.width=Inches(widths[i]); p=c.paragraphs[0]; p.paragraph_format.space_after=Pt(0)
        p.alignment = WD_ALIGN_PARAGRAPH.LEFT if i in (1,2) else WD_ALIGN_PARAGRAPH.CENTER
        run_style(p.add_run(val), 6.7 if i==2 else 7.1)

doc.add_paragraph()
note = doc.add_paragraph(); run_style(note.add_run('Nota: '), 8, True); run_style(note.add_run('la tabla contiene 38 requisitos funcionales y 11 no funcionales. Los estados se conservan como Pendiente hasta contar con evidencia de validación.'), 8)
for sec in doc.sections:
    fp = sec.footer.paragraphs[0]; fp.alignment=WD_ALIGN_PARAGRAPH.CENTER; run_style(fp.add_run('BienesInformaticos1 | Matriz de requisitos'), 7.5, False, '666666')

OUT.parent.mkdir(parents=True, exist_ok=True); doc.save(OUT); print(OUT.resolve())
