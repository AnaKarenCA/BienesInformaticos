import fs from 'node:fs/promises';
import { Presentation } from 'file:///C:/Users/carmo/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/@oai/artifact-tool/dist/artifact_tool.mjs';

const out = 'C:/laragon/www/BienesInformaticos1/.build_presentacion/delimitacion_problema_mockup.png';
function box(s, geometry, x, y, w, h, fill, line = 'none') { return s.shapes.add({ geometry, position:{left:x,top:y,width:w,height:h}, fill, line:{style:'solid',fill:line,width:line==='none'?0:1} }); }
function tx(s, value, x, y, w, h, style={}) { const a=s.shapes.add({geometry:'textbox',position:{left:x,top:y,width:w,height:h},fill:'none',line:{style:'solid',fill:'none',width:0}}); a.text=value; a.text.style={fontFamily:'Aptos',fontSize:18,color:'slate-800',...style}; return a; }
async function main(){
  const p=Presentation.create({slideSize:{width:1280,height:720}}); const s=p.slides.add(); s.background.fill='white';
  box(s,'rect',0,0,1280,84,'green-900');
  tx(s,'DELIMITACIÓN DEL PROBLEMA',64,22,780,42,{fontSize:31,bold:true,color:'white'});
  tx(s,'Sistema de Identificación y Gestión Interna del Área de Tecnologías de la Información',66,96,1080,28,{fontSize:15,color:'slate-500'});

  box(s,'roundRect',66,150,730,238,'slate-50','slate-200');
  tx(s,'SITUACIÓN IDENTIFICADA',94,176,420,25,{fontSize:15,bold:true,color:'green-900'});
  tx(s,'Necesidad de fortalecer la identificación y el seguimiento interno de los bienes informáticos.',94,218,650,70,{fontSize:28,bold:true,color:'green-900'});
  tx(s,'La información de ubicación, responsable, movimientos, antecedentes y bajas no se consultaba dentro de un mismo flujo.',94,306,640,52,{fontSize:18,color:'slate-600'});

  box(s,'roundRect',832,150,382,238,'green-50','green-200');
  tx(s,'DELIMITACIÓN',860,176,250,25,{fontSize:15,bold:true,color:'green-900'});
  tx(s,'Institución',860,218,130,22,{fontSize:15,bold:true,color:'slate-500'});
  tx(s,'Centro Cultural Mexiquense',860,242,300,26,{fontSize:18,bold:true,color:'slate-800'});
  tx(s,'Área',860,282,130,22,{fontSize:15,bold:true,color:'slate-500'});
  tx(s,'Departamento de Tecnologías de la Información',860,306,310,48,{fontSize:18,bold:true,color:'slate-800'});

  tx(s,'PROCESOS ATENDIDOS',66,438,400,25,{fontSize:15,bold:true,color:'green-900'});
  const items=[['01','Identificación'],['02','Resguardos y responsables'],['03','Movimientos internos'],['04','Seguimiento histórico'],['05','Documentación'],['06','Bajas de resguardo']];
  let x=66; for(const [n,label] of items){ box(s,'roundRect',x,478,178,92,'white','green-200'); tx(s,n,x+16,494,38,22,{fontSize:18,bold:true,color:'green-900'}); tx(s,label,x+16,526,145,32,{fontSize:17,bold:true,color:'slate-800'}); x+=194; }
  box(s,'rect',66,652,1148,14,'green-900');
  tx(s,'Ámbito: bienes informáticos gestionados por el área. No sustituye la administración patrimonial institucional.',66,612,1110,26,{fontSize:15,color:'slate-500'});
  await fs.writeFile(out,new Uint8Array(await (await p.export({slide:s,format:'png',scale:1})).arrayBuffer()));
}
main().catch(e=>{console.error(e);process.exitCode=1;});
