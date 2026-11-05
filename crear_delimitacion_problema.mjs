import fs from 'node:fs/promises';
import { Presentation, PresentationFile } from 'file:///C:/Users/carmo/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/@oai/artifact-tool/dist/artifact_tool.mjs';

const OUT = 'C:/laragon/www/BienesInformaticos1/salida_presentacion';
const BUILD = 'C:/laragon/www/BienesInformaticos1/.build_presentacion';
const FONT = 'Aptos';
const green = 'green-900';
const gray = 'slate-600';
function shape(slide, geometry, x, y, w, h, fill, line = 'none') {
  return slide.shapes.add({ geometry, position: { left: x, top: y, width: w, height: h }, fill, line: { style: 'solid', fill: line, width: line === 'none' ? 0 : 1 } });
}
function txt(slide, value, x, y, w, h, style = {}) {
  const s = slide.shapes.add({ geometry: 'textbox', position: { left: x, top: y, width: w, height: h }, fill: 'none', line: { style: 'solid', fill: 'none', width: 0 } });
  s.text = value; s.text.style = { fontFamily: FONT, fontSize: 17, color: gray, ...style }; return s;
}
async function writeBlob(path, blob) { await fs.writeFile(path, new Uint8Array(await blob.arrayBuffer())); }

async function main() {
  await fs.mkdir(OUT, { recursive: true }); await fs.mkdir(BUILD, { recursive: true });
  const p = Presentation.create({ slideSize: { width: 1280, height: 720 } });
  const s = p.slides.add(); s.background.fill = 'white';
  shape(s, 'rect', 0, 0, 1280, 16, green);
  txt(s, 'Delimitación del problema', 64, 45, 900, 55, { fontSize: 38, bold: true, color: green });
  txt(s, 'Situación actual y enfoque del proyecto', 66, 98, 700, 28, { fontSize: 17, color: 'slate-500' });

  // Problem statement: one coherent paragraph, similar to the reference slide.
  shape(s, 'roundRect', 64, 154, 1152, 186, 'slate-100', 'slate-300');
  txt(s, 'PLANTEAMIENTO DEL PROBLEMA', 94, 180, 430, 27, { fontSize: 17, bold: true, color: green });
  txt(s, 'En el Departamento de Tecnologías de la Información del Centro Cultural Mexiquense, el control de los bienes informáticos requiere identificar cada equipo, conocer su ubicación y responsable, y conservar el historial de sus movimientos. La falta de un mecanismo centralizado dificulta consultar información actualizada, dar seguimiento a los cambios y gestionar oportunamente las bajas.', 94, 222, 1080, 92, { fontSize: 20, color: 'slate-700' });

  // Delimitation and scope.
  txt(s, 'DELIMITACIÓN', 64, 386, 300, 28, { fontSize: 17, bold: true, color: green });
  shape(s, 'roundRect', 64, 426, 548, 178, 'white', 'green-700');
  txt(s, 'El proyecto se concentra en los bienes informáticos administrados por el Departamento de Tecnologías de la Información y en los procesos internos relacionados con su control.', 92, 455, 490, 110, { fontSize: 20, color: 'slate-700' });

  txt(s, 'ALCANCE DEL SISTEMA', 670, 386, 360, 28, { fontSize: 17, bold: true, color: green });
  shape(s, 'roundRect', 670, 426, 546, 178, 'green-900', 'none');
  const items = ['Identificación mediante códigos QR', 'Registro de movimientos y ubicación', 'Seguimiento histórico y responsables', 'Gestión de bajas y generación de reportes'];
  items.forEach((v, i) => {
    shape(s, 'roundRect', 700, 448 + i * 34, 22, 22, 'white');
    txt(s, '✓', 700, 448 + i * 34, 22, 21, { fontSize: 15, bold: true, color: green, align: 'center' });
    txt(s, v, 738, 448 + i * 34, 430, 23, { fontSize: 16, color: 'white' });
  });
  txt(s, 'Sistema de Identificación y Gestión Interna del Área de Tecnologías de la Información', 64, 653, 1000, 22, { fontSize: 13, color: 'slate-500' });
  shape(s, 'rect', 64, 684, 1152, 16, green);

  await writeBlob(`${BUILD}/delimitacion_problema.png`, await p.export({ slide: s, format: 'png', scale: 1 }));
  const pptx = await PresentationFile.exportPptx(p);
  await pptx.save(`${OUT}/Delimitacion_del_problema_Centro_Cultural_Mexiquense.pptx`);
}
main().catch((e) => { console.error(e); process.exitCode = 1; });
