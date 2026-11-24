from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.enum.style import WD_STYLE_TYPE

OUT = r"C:\laragon\www\BienesInformaticos1\docs\Documentacion_Institucional_BienesInformaticos1.docx"
RED = "751740"
GRAY = "F2F4F7"
BORDER = "D9D9D9"

doc = Document()
sec = doc.sections[0]
sec.top_margin = Inches(.75); sec.bottom_margin = Inches(.7)
sec.left_margin = Inches(.8); sec.right_margin = Inches(.8)

styles = doc.styles
styles['Normal'].font.name = 'Aptos'; styles['Normal'].font.size = Pt(10); styles['Normal'].font.color.rgb = RGBColor(0,0,0)
styles['Normal']._element.rPr.rFonts.set(qn('w:eastAsia'), 'Aptos')
for name, size in [('Title', 22), ('Heading 1', 16), ('Heading 2', 13), ('Heading 3', 11)]:
    st = styles[name]; st.font.name = 'Aptos Display' if name != 'Normal' else 'Aptos'; st.font.size = Pt(size); st.font.bold = name != 'Title'; st.font.color.rgb = RGBColor(0,0,0)
    st._element.rPr.rFonts.set(qn('w:eastAsia'), st.font.name)
styles['Title'].paragraph_format.space_after = Pt(18)
for n in ['Heading 1','Heading 2','Heading 3']:
    styles[n].paragraph_format.space_before = Pt(14); styles[n].paragraph_format.space_after = Pt(6)

def shade(cell, fill):
    tcPr = cell._tc.get_or_add_tcPr(); shd = tcPr.find(qn('w:shd'))
    if shd is None: shd = OxmlElement('w:shd'); tcPr.append(shd)
    shd.set(qn('w:fill'), fill)

def borders(table):
    tblPr = table._tbl.tblPr; b = tblPr.first_child_found_in('w:tblBorders')
    if b is None: b = OxmlElement('w:tblBorders'); tblPr.append(b)
    for edge in ('top','left','bottom','right','insideH','insideV'):
        tag = 'w:' + edge; el = b.find(qn(tag))
        if el is None: el = OxmlElement(tag); b.append(el)
        el.set(qn('w:val'),'single'); el.set(qn('w:sz'),'4'); el.set(qn('w:color'),BORDER)

def table(headers, rows, widths=None):
    t = doc.add_table(rows=1, cols=len(headers)); t.alignment = WD_TABLE_ALIGNMENT.CENTER; t.style = 'Table Grid'; borders(t)
    for i,h in enumerate(headers):
        c=t.rows[0].cells[i]; c.text=h; shade(c, RED); c.vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
        for p in c.paragraphs:
            p.alignment=WD_ALIGN_PARAGRAPH.CENTER
            for r in p.runs: r.font.bold=True; r.font.color.rgb=RGBColor(255,255,255); r.font.size=Pt(9)
    for ri,row in enumerate(rows):
        cells=t.add_row().cells
        for i,val in enumerate(row):
            cells[i].text=str(val); cells[i].vertical_alignment=WD_CELL_VERTICAL_ALIGNMENT.CENTER
            if ri%2==1: shade(cells[i], GRAY)
            for p in cells[i].paragraphs:
                for r in p.runs: r.font.size=Pt(8.5)
    if widths:
        for row in t.rows:
            for i,w in enumerate(widths): row.cells[i].width=Inches(w)
    doc.add_paragraph().paragraph_format.space_after=Pt(1)
    return t

def p(text='', bold_start=None):
    para=doc.add_paragraph()
    if bold_start and text.startswith(bold_start):
        para.add_run(bold_start).bold=True; para.add_run(text[len(bold_start):])
    else: para.add_run(text)
    para.paragraph_format.space_after=Pt(6)
    return para

def code(text):
    para=doc.add_paragraph(); para.style='No Spacing'; para.paragraph_format.left_indent=Inches(.25)
    r=para.add_run(text); r.font.name='Consolas'; r.font.size=Pt(8); r.font.color.rgb=RGBColor(40,40,40)
    return para

# Cover
doc.add_paragraph().paragraph_format.space_after=Pt(50)
title=doc.add_paragraph(style='Title'); title.alignment=WD_ALIGN_PARAGRAPH.CENTER; title.add_run('Sistema de Identificación y Gestión Interna de Bienes Informáticos')
sub=doc.add_paragraph(); sub.alignment=WD_ALIGN_PARAGRAPH.CENTER; sub.add_run('Documentación técnica institucional').bold=True
doc.add_paragraph().paragraph_format.space_after=Pt(100)
for line in ['Institución: PENDIENTE DE PROPORCIONAR','Área responsable: Departamento de Tecnologías de la Información','Proyecto: BienesInformaticos1','Versión del documento: 1.0','Fecha de elaboración: 12 de noviembre de 2026','Elaboró: PENDIENTE DE PROPORCIONAR','Revisó: PENDIENTE DE PROPORCIONAR','Autorizó: PENDIENTE DE PROPORCIONAR']:
    q=doc.add_paragraph(); q.alignment=WD_ALIGN_PARAGRAPH.CENTER; q.add_run(line)
doc.add_page_break()

doc.add_heading('Documentación general', level=1)
p('El presente documento describe la estructura, operación y validación del sistema interno para administrar bienes informáticos del Departamento de Tecnologías de la Información. Su finalidad es servir como referencia institucional para comprender cómo se registran, consultan, asignan, trasladan y documentan los bienes.')
doc.add_heading('Objetivo', level=2)
p('Centralizar el registro y control interno de bienes informáticos, resguardantes, unidades administrativas, custodias, movimientos, traspasos y documentos relacionados, conservando antecedentes para consulta posterior.')
doc.add_heading('Alcance y delimitaciones', level=2)
table(['Incluye','No incluye'],[
    ['Computadoras, laptops, impresoras, monitores, servidores, switches, cables y otros bienes informáticos.','Bienes inmuebles o sustitución de los sistemas patrimoniales oficiales.'],
    ['Catálogos, inventario, resguardos, identificación QR, traspasos, archivo documental y reportes.','Almacenamiento de fotografías de equipos.'],
    ['Desactivación lógica de bienes y conservación del historial.','Baja patrimonial institucional definitiva.']])
doc.add_heading('Requisitos de referencia', level=2)
p('La documentación debe trazarse exclusivamente con el catálogo aprobado RF-001 a RF-038 y RNF-001 a RNF-011. Los estados de implementación y de prueba se registran por separado para no confundir la existencia del requisito con su verificación.')

doc.add_heading('Base de datos', level=1)
p('La estructura se verificó directamente en la base activa bienes_informaticos, posterior a la migración 20261112_depurar_columnas_obsoletas.sql. La base contiene 32 tablas. Las columnas eliminadas no se documentan como parte del esquema vigente.')
doc.add_heading('Inventario de tablas', level=2)
groups=[
('Usuarios y seguridad','bee_users; bee_roles; bee_permisos; bee_roles_permisos; audit_log; bee_profile_security_attempts; password_reset_requests'),
('Catálogos y unidades','activo_generico; grupo_activo; activo_especifico; marca; modelo; material; color; estado_uso; tipo_unidad_administrativa; ubicacion; unidad_administrativa'),
('Bienes','bien; componente; codigo_barra'),('Custodia','resguardante; resguardo; baja_resguardo'),('Movimientos y traspasos','movimiento_bien; traspaso; traspaso_bien; traspaso_evento'),('Documentación','traspaso_documento'),('Auxiliares','options; posts; pruebas')]
table(['Grupo','Tablas','Finalidad'],[(a,b,{'Usuarios y seguridad':'Autenticación, roles, permisos, auditoría y seguridad del perfil.','Catálogos y unidades':'Clasificación, características y estructura administrativa.','Bienes':'Inventario, componentes y códigos de identificación.','Custodia':'Personas responsables, asignaciones y bajas de resguardo.','Movimientos y traspasos':'Historial operativo y expedientes de traslado.','Documentación':'Archivos asociados a expedientes y bienes.','Auxiliares':'Tablas heredadas o de apoyo del framework.'}[a]) for a,b in groups])
doc.add_heading('Diccionario resumido de tablas principales', level=2)
dict_rows=[
('bien','id_bien INT PK; id_unidad INT FK; id_activo_especifico INT FK; id_material INT FK; id_marca INT FK; id_modelo INT FK; id_color INT FK; id_estado_uso INT FK; id_ubicacion INT FK; fechas DATE NULL; activo TINYINT NOT NULL','Registro central del inventario. La fecha operativa de asignación proviene de resguardo.fecha_asignacion.'),
('resguardante','id_resguardante INT PK; nombre VARCHAR(100); apellidos; csp VARCHAR(9) UNIQUE; id_unidad INT FK NULL; notas VARCHAR(250) NULL; activo TINYINT','Persona responsable del bien.'),
('resguardo','id_resguardo INT PK; id_bien INT FK; id_resguardante INT FK; csp; fecha_asignacion DATE NULL; fecha_devolucion DATE NULL; activo TINYINT','Custodia vigente o histórica.'),
('movimiento_bien','id_movimiento INT PK; id_bien INT FK; id_usuario INT FK NULL; tipo_movimiento; ubicaciones y resguardantes anteriores/nuevos; fechas; motivo; observaciones','Bitácora histórica con datos relacionales y snapshots descriptivos.'),
('traspaso','id_traspaso INT PK; folio UNIQUE; tipo; estado; unidades; responsables; fechas y motivos del ciclo','Expediente de traspaso y su ciclo de validación.'),
('traspaso_bien','id_traspaso_bien INT PK; id_traspaso FK; id_bien FK; resguardos origen/destino; id_movimiento NULL; ubicación destino NULL; snapshot JSON','Bienes incluidos en cada expediente.'),
('traspaso_documento','id_traspaso_documento INT PK; id_traspaso FK; id_bien FK NULL; tipo; ruta; MIME; tamaño; hash; versión; usuario y fecha','Documentos digitalizados y sus versiones.'),
('audit_log','id_auditoria BIGINT PK; usuario; acción; módulo; resultado; IP; MAC cuando es verificable; valores antes/después JSON','Registro de operaciones y resultados de seguridad.'),
('unidad_administrativa','id_unidad INT PK; codigo_ua; tipo FK; nombre; id_padre FK; activo','Jerarquía administrativa.'),
('ubicacion','id_ubicacion INT PK; municipio; localidad; ubicacion_fisica; activo; municipio_activo','Catálogo de localidades y estado municipal.')]
table(['Tabla','Campos principales verificados','Descripción'],dict_rows)
doc.add_heading('Columnas retiradas', level=2)
p('La migración eliminó las descripciones de clasificación, los campos textuales heredados de material y color, el motivo de baja de resguardo y la clave interna redundante del resguardante. Se conservaron los IDs de material y color, resguardante.notas, bien.fecha_asignacion y las columnas históricas de movimientos y traspasos.')
doc.add_heading('Diagrama entidad relación', level=2)
code('''erDiagram\n  activo_generico ||--o{ grupo_activo : contiene\n  grupo_activo ||--o{ activo_especifico : clasifica\n  activo_especifico ||--o{ bien : identifica\n  material ||--o{ bien : relaciona\n  color ||--o{ bien : relaciona\n  unidad_administrativa ||--o{ bien : administra\n  ubicacion ||--o{ bien : localiza\n  bien ||--o{ resguardo : tiene\n  resguardante ||--o{ resguardo : recibe\n  bien ||--o{ movimiento_bien : registra\n  traspaso ||--o{ traspaso_bien : incluye\n  bien ||--o{ traspaso_bien : participa\n  traspaso ||--o{ traspaso_documento : conserva\n  traspaso ||--o{ traspaso_evento : registra\n  bee_users ||--o{ audit_log : genera''')
doc.add_heading('Integridad referencial', level=2)
p('MySQL protege relaciones mediante claves foráneas. Las eliminaciones se restringen en relaciones patrimoniales sensibles, mientras que otras referencias permiten conservar el historial mediante SET NULL. El código PHP agrega validaciones de estado, permisos, duplicados, CSRF, custodia vigente y compatibilidad entre unidades y resguardantes.')

doc.add_heading('Procesos y operaciones CRUD', level=1)
p('Los procesos se ejecutan mediante rutas HTTP, controladores, modelos y servicios. La tabla siguiente sirve como índice para incorporar posteriormente capturas y casos de prueba detallados.')
crud=[
('Bienes','/bienes','Registrar, consultar, editar, desactivar y consultar detalle','bienesController; BienModel'),
('Catálogos','/catalogos','Consultar, registrar, editar, activar y desactivar','catalogosController; CatalogoModel'),
('Resguardantes','/catalogos/resguardantes','Registrar, editar, consultar, activar y reasignar custodias','catalogosController; ResguardanteModel'),
('Resguardos','/resguardos','Consultar custodias, asignar, cambiar responsable, cerrar y dar de baja','resguardosController; ResguardoModel'),
('Traspasos','/traspasos','Crear expediente, validar, rechazar, entregar, recibir, cancelar y revertir','traspasosController; TraspasoModel'),
('Documentos','/documentos','Cargar, consultar, versionar, validar y archivar evidencias','documentosController; TraspasoDocumentService'),
('Identificar bien','/identificar','Leer QR o buscar por identificador y consultar detalle','identificarController; BienModel'),
('Reportes','/bienes','Aplicar filtros y generar PDF o Excel','reportesController; ReporteModel')]
table(['Módulo','Ruta','Operaciones','Componentes'],crud)
doc.add_heading('Catálogos', level=2)
p('La clasificación de bienes se organiza como activo genérico, grupo de activo y activo específico. Material, color, marca, modelo, estado de uso, ubicación y unidad administrativa funcionan como catálogos relacionados por identificadores. Las descripciones de clasificación ya no forman parte del formulario ni del esquema vigente.')

doc.add_heading('Roles de usuario', level=1)
table(['Módulo','Administrador','Capturista','Consultor'],[
('Inventario','Consultar, registrar, editar, desactivar y reportar','Consultar y operar según permisos asignados','Consultar'),
('Catálogos','Administrar y activar/desactivar','Operar según permisos asignados','Consultar'),
('Resguardos','Administrar y consultar historial','Registrar y actualizar según permisos','Consultar'),
('Traspasos','Validar, rechazar, cancelar y administrar','Crear y dar seguimiento según permisos','Consultar'),
('Documentos','Cargar, validar y consultar','Cargar y consultar según permisos','Consultar o descargar según permiso'),
('Usuarios y permisos','Administrar','Sin administración global','Sin administración'),
('Auditoría','Consultar','Sin acceso salvo permiso específico','Sin acceso salvo permiso específico')])
p('La autorización efectiva debe comprobarse en el backend y en los registros de permisos de MySQL; la visibilidad de un botón no constituye por sí sola una autorización.')

doc.add_heading('Capturas de pantalla', level=1)
p('Las siguientes capturas deben obtenerse del entorno autorizado y deben incluir número de figura, ruta, explicación y requisito relacionado. No se consideran ejecutadas hasta contar con la imagen real.')
captures=[('Figura 1','Inicio de sesión','/login','Autenticación y protección de acceso','RNF-001','Pendiente'),('Figura 2','Inicio del sistema','/inicio','Panel principal y navegación','RF-001','Pendiente'),('Figura 3','Inventario','/bienes','Consulta y filtros de bienes','RF-002','Pendiente'),('Figura 4','Registrar bien','/bienes/registrar','Alta de bien y resguardo inicial','RF-003','Pendiente'),('Figura 5','Detalle de bien','/bienes/detalle/{id}','Consulta de historial y datos','RF-004','Pendiente'),('Figura 6','Identificar bien','/identificar','QR y búsqueda manual','RF-025','Pendiente'),('Figura 7','Catálogos','/catalogos','Administración jerárquica','RF-010','Pendiente'),('Figura 8','Resguardos','/resguardos','Custodias vigentes e históricas','RF-018','Pendiente'),('Figura 9','Traspasos','/traspasos','Listado y estados','RF-028','Pendiente'),('Figura 10','Crear traspaso','/traspasos/crear','Creación y oficio de autorización','RF-029','Pendiente'),('Figura 11','Documentos','/documentos','Archivo documental','RF-031','Pendiente'),('Figura 12','Reportes','/bienes','Exportación PDF y Excel','RF-035','Pendiente'),('Figura 13','Usuarios','/admin/usuarios','Administración de usuarios','RF-036','Pendiente'),('Figura 14','Auditoría','/admin/auditoria','Consulta de operaciones','RNF-009','Pendiente')]
table(['Figura','Pantalla','Ruta','Qué demuestra','Requisito','Estado'],captures)

doc.add_heading('Validación y pruebas', level=1)
p('La matriz distingue pruebas ejecutadas de pruebas pendientes. Las comprobaciones realizadas durante esta documentación fueron estáticas y de esquema; no sustituyen las pruebas funcionales de interfaz.')
tests=[
('CP-001','Registro de bien','/bienes/registrar','Administrador/Capturista','Datos válidos, material y color por ID','Crear bien, código QR, resguardo y movimiento','Pendiente de ejecución'),
('CP-002','Validación obligatoria','/bienes/registrar','Capturista','Campos requeridos vacíos','Mostrar errores y no guardar','Pendiente de ejecución'),
('CP-003','Edición de bien','/bienes/editar/{id}','Administrador/Capturista','Modificar datos existentes','Actualizar sin crear duplicado','Pendiente de ejecución'),
('CP-004','Fecha de asignación','/bienes/registrar; /resguardos','Capturista','Resguardo vigente con fecha','Mostrar resguardo.fecha_asignacion','Verificación SQL: 0 vigentes sin fecha'),
('CP-005','Baja de resguardante','/resguardos','Administrador/Capturista','Fecha y observaciones','Cerrar custodia y conservar historial','Pendiente de ejecución'),
('CP-006','Municipio inactivo','/catalogos/ubicaciones','Administrador','Desactivar municipio','Desactivar también sus localidades','Código aplicado; prueba UI pendiente'),
('CP-007','Traspaso','/traspasos/crear','Capturista','Bienes y oficio válidos','Crear expediente y actualizar estado','Pendiente de ejecución'),
('CP-008','Documento','/documentos','Administrador/Capturista','Cargar documento válido','Guardar hash, versión y relación','Pendiente de ejecución'),
('CP-009','QR','/identificar','Consultor','Código QR válido','Mostrar ficha del bien','Pendiente de ejecución'),
('CP-010','Reporte','/bienes','Consultor','Filtro y formato PDF/Excel','Descargar archivo correcto','Pendiente de ejecución'),
('CP-011','Acceso sin permiso','Rutas privadas','Todos','Sesión o permiso insuficiente','Denegar operación','Pendiente de ejecución'),
('CP-012','CSRF','Formularios POST','Todos','Token inválido o expirado','Rechazar solicitud','Pendiente de ejecución')]
table(['ID','Proceso','Ruta','Rol','Escenario','Resultado esperado','Estado'],tests)

doc.add_heading('Información pendiente', level=1)
for item in ['Institución y autoridades para la carátula.','Capturas reales de cada módulo.','Resultados obtenidos de las pruebas funcionales de interfaz.','Confirmación documental de permisos efectivos por rol.','Aprobación institucional y firmas de entrega.']:
    doc.add_paragraph(item, style='List Bullet')

doc.add_heading('Conclusión', level=1)
p('El sistema presenta una arquitectura MVC basada en Bee Framework 1.5.8 y una base MySQL normalizada para clasificar bienes, administrar custodias, registrar movimientos, tramitar traspasos y conservar documentación. La etapa de validación y entrega permanece abierta hasta completar las capturas, ejecutar los casos de prueba y obtener la aprobación institucional correspondiente.')

footer=sec.footer.paragraphs[0]; footer.alignment=WD_ALIGN_PARAGRAPH.CENTER; footer.add_run('BienesInformaticos1 | Documentación técnica institucional').font.size=Pt(8)
doc.save(OUT)
print(OUT)
