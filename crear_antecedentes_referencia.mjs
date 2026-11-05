import fs from 'node:fs/promises';
import { Presentation, PresentationFile } from 'file:///C:/Users/carmo/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/@oai/artifact-tool/dist/artifact_tool.mjs';

const OUT = 'C:/laragon/www/BienesInformaticos1/salida_presentacion';
const BUILD = 'C:/laragon/www/BienesInformaticos1/.build_presentacion';
const FONT = 'Aptos';
const green = 'green-900';
const greenLight = 'slate-100';
const gray = 'slate-600';

async function writeBlob(path, blob) { await fs.writeFile(path, new Uint8Array(await blob.arrayBuffer())); }
function shape(slide, geometry, x, y, w, h, fill, line = 'none') {
  return slide.shapes.add({ geometry, position: { left: x, top: y, width: w, height: h }, fill, line: { style: 'solid', fill: line, width: line === 'none' ? 0 : 1 } });
}
function txt(slide, value, x, y, w, h, style = {}) {
  const s = slide.shapes.add({ geometry: 'textbox', position: { left: x, top: y, width: w, height: h }, fill: 'none', line: { style: 'solid', fill: 'none', width: 0 } });
  s.text = value;
  s.text.style = { fontFamily: FONT, fontSize: 16, color: gray, ...style };
  return s;
}

async function main() {
  await fs.mkdir(OUT, { recursive: true }); await fs.mkdir(BUILD, { recursive: true });
  const p = Presentation.create({ slideSize: { width: 1280, height: 720 } });
  const s = p.slides.add(); s.background.fill = 'white';

  // Left organizational path, matching the supplied reference composition.
  shape(s, 'rect', 0, 0, 360, 720, green);
  shape(s, 'rect', 22, 28, 316, 664, 'white');
  shape(s, 'roundRect', 75, 67, 210, 50, 'slate-300');
  txt(s, 'Área de\nparticipación', 75, 76, 210, 35, { fontSize: 17, bold: true, color: gray, align: 'center' });
  const nodes = [
    { y: 170, h: 66, text: 'Secretaría de\nCultura y Turismo', fill: 'white' },
    { y: 292, h: 86, text: 'Unidad de Información,\nPlaneación, Programación\ny Evaluación (UIPPE)', fill: 'white' },
    { y: 434, h: 86, text: 'Departamento de\nTecnologías de la\nInformación', fill: 'slate-300' },
  ];
  nodes.forEach((n, i) => {
    shape(s, 'roundRect', 52, n.y, 256, n.h, n.fill, green);
    txt(s, n.text, 62, n.y + 13, 236, n.h - 20, { fontSize: i === 1 ? 14 : 16, bold: i === 2, color: 'slate-800', align: 'center' });
    if (i < nodes.length - 1) {
      shape(s, 'rect', 178, n.y + n.h, 2, nodes[i + 1].y - (n.y + n.h), green);
      shape(s, 'triangle', 170, nodes[i + 1].y - 11, 18, 12, green);
    }
  });

  // Main content.
  txt(s, 'Antecedentes', 405, 51, 650, 60, { fontSize: 44, bold: true, color: green, align: 'center' });
  txt(s, 'Institución receptora', 378, 137, 250, 28, { fontSize: 18, bold: true, color: gray });
  txt(s, 'Centro Cultural Mexiquense - Secretaría de Cultura y Turismo\nToluca, Estado de México', 378, 173, 780, 54, { fontSize: 17, color: gray });

  txt(s, 'Funciones relacionadas con el proyecto', 378, 260, 470, 28, { fontSize: 18, bold: true, color: gray });
  const funcs = [
    ['Administración del\ninventario', 386],
    ['Soporte y mantenimiento\nde equipos', 565],
    ['Registro de usuarios\ny bienes', 744],
    ['Control de inventario\ny resguardos', 923],
  ];
  funcs.forEach(([label, x], i) => {
    shape(s, 'rect', x + 55, 302, 70, 70, 'slate-100', green);
    txt(s, ['01', '02', '03', '04'][i], x + 55, 325, 70, 24, { fontSize: 19, bold: true, color: green, align: 'center' });
    txt(s, label, x, 388, 180, 44, { fontSize: 15, color: gray, align: 'center' });
  });
  [565, 744, 923].forEach((x) => shape(s, 'rect', x - 16, 322, 1, 116, 'slate-300'));

  txt(s, 'Necesidad identificada', 378, 484, 320, 28, { fontSize: 18, bold: true, color: gray });
  txt(s, 'Mejorar la identificación, ubicación y seguimiento de los bienes informáticos mediante información centralizada y actualizada.', 378, 523, 785, 52, { fontSize: 17, color: gray });
  txt(s, 'Sistema de Identificación y Gestión Interna del Área de Tecnologías de la Información', 378, 640, 780, 22, { fontSize: 13, color: gray });
  shape(s, 'rect', 378, 668, 785, 18, green);

  await writeBlob(`${BUILD}/antecedentes_referencia.png`, await p.export({ slide: s, format: 'png', scale: 1 }));
  const pptx = await PresentationFile.exportPptx(p);
  await pptx.save(`${OUT}/Antecedentes_Centro_Cultural_Mexiquense_referencia_v2.pptx`);
}
main().catch((e) => { console.error(e); process.exitCode = 1; });
