import fs from 'node:fs/promises';
import { Presentation, PresentationFile } from 'file:///C:/Users/carmo/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/@oai/artifact-tool/dist/artifact_tool.mjs';

const OUT = 'C:/laragon/www/BienesInformaticos1/salida_presentacion';
const BUILD = 'C:/laragon/www/BienesInformaticos1/.build_presentacion';
const FONT = 'Aptos';

async function writeBlob(path, blob) {
  await fs.writeFile(path, new Uint8Array(await blob.arrayBuffer()));
}

function box(slide, x, y, w, h, fill, line = 'none', radius = 'rounded') {
  return slide.shapes.add({
    geometry: radius === 'square' ? 'rect' : 'roundRect',
    position: { left: x, top: y, width: w, height: h },
    fill,
    line: { style: 'solid', fill: line, width: line === 'none' ? 0 : 1 },
    ...(radius === 'rounded' ? { borderRadius: 'rounded-xl' } : {}),
  });
}

function text(slide, value, x, y, w, h, style = {}) {
  const s = slide.shapes.add({
    geometry: 'textbox',
    position: { left: x, top: y, width: w, height: h },
    fill: 'none',
    line: { style: 'solid', fill: 'none', width: 0 },
  });
  s.text = value;
  s.text.style = { fontFamily: FONT, fontSize: 18, color: 'slate-800', ...style };
  return s;
}

async function main() {
  await fs.mkdir(OUT, { recursive: true });
  await fs.mkdir(BUILD, { recursive: true });
  const p = Presentation.create({ slideSize: { width: 1280, height: 720 } });
  const s = p.slides.add();
  s.background.fill = 'white';

  // Purple accent header, matching the supplied reference deck.
  box(s, 0, 0, 1280, 82, 'purple-800', 'none', 'square');
  text(s, 'ANTECEDENTES', 66, 22, 560, 42, { fontSize: 32, bold: true, color: 'white' });
  text(s, 'Contexto institucional de las prácticas profesionales', 68, 88, 760, 34, { fontSize: 18, color: 'slate-500' });

  // Left: institution and area.
  box(s, 68, 150, 460, 425, 'purple-50', 'purple-200');
  text(s, 'INSTITUCIÓN RECEPTORA', 94, 178, 400, 25, { fontSize: 15, bold: true, color: 'purple-700' });
  text(s, 'Centro Cultural Mexiquense', 94, 216, 390, 38, { fontSize: 27, bold: true, color: 'purple-900' });
  text(s, 'Secretaría de Cultura y Turismo\nToluca, Estado de México', 94, 260, 390, 62, { fontSize: 20, color: 'slate-700' });
  box(s, 94, 350, 388, 1, 'purple-200', 'none', 'square');
  text(s, 'ÁREA DE PARTICIPACIÓN', 94, 378, 350, 25, { fontSize: 15, bold: true, color: 'purple-700' });
  text(s, 'Departamento de Tecnologías\nde la Información', 94, 416, 380, 72, { fontSize: 23, bold: true, color: 'slate-800' });
  text(s, 'Vinculación con la UIPPE', 94, 510, 360, 28, { fontSize: 18, italic: true, color: 'slate-600' });

  // Right: activities and need, as a clear progression.
  text(s, 'ACTIVIDADES RELACIONADAS CON EL PROYECTO', 590, 153, 610, 30, { fontSize: 15, bold: true, color: 'purple-700' });
  const rows = [
    ['01', 'Administración del inventario', 'Registro y actualización de bienes informáticos'],
    ['02', 'Soporte y mantenimiento', 'Atención de equipos y seguimiento de incidencias'],
    ['03', 'Usuarios y resguardos', 'Control de asignaciones y responsables'],
  ];
  let y = 201;
  for (const [n, title, desc] of rows) {
    box(s, 592, y, 610, 78, 'white', 'purple-200');
    box(s, 612, y + 17, 44, 44, 'purple-700', 'none');
    text(s, n, 612, y + 26, 44, 22, { fontSize: 16, bold: true, color: 'white', align: 'center' });
    text(s, title, 680, y + 14, 470, 27, { fontSize: 20, bold: true, color: 'slate-800' });
    text(s, desc, 680, y + 43, 480, 23, { fontSize: 16, color: 'slate-600' });
    y += 91;
  }

  box(s, 590, 480, 612, 143, 'purple-800', 'none');
  text(s, 'NECESIDAD IDENTIFICADA', 618, 500, 530, 24, { fontSize: 15, bold: true, color: 'purple-200' });
  text(s, 'Centralizar y mantener actualizada la información para identificar, localizar y dar seguimiento a los bienes informáticos.', 618, 533, 540, 72, { fontSize: 18, bold: true, color: 'white' });

  text(s, 'Sistema de Identificación y Gestión Interna del Área de Tecnologías de la Información', 68, 663, 1100, 25, { fontSize: 14, color: 'slate-500' });
  const png = await p.export({ slide: s, format: 'png', scale: 1 });
  await writeBlob(`${BUILD}/antecedentes.png`, png);
  const pptx = await PresentationFile.exportPptx(p);
  await pptx.save(`${OUT}/Antecedentes_Centro_Cultural_Mexiquense_v2.pptx`);
}

main().catch((e) => { console.error(e); process.exitCode = 1; });
