'use strict';
async function report118(L, data, keys, horizontal, conclusion) {
 const t=data.template, doc=await L.PDFDocument.create();
 const normal=await doc.embedFont(L.StandardFonts.Helvetica);
 const bold=await doc.embedFont(L.StandardFonts.HelveticaBold);
 const navy=L.rgb(.07,.16,.26),teal=L.rgb(.01,.42,.39),pale=L.rgb(.92,.96,.97),white=L.rgb(1,1,1);
 const [w,h]=horizontal?[792,612]:[612,792], x=42,W=w-2*x, bottom=t.margen+18;
 let bg,page,y;
 if(data.paper){
  const src=await L.PDFDocument.load(data.paper);
  bg=await doc.embedPage(src.getPage(0));
  if((bg.width>bg.height)!==horizontal)throw Error('La orientación debe coincidir con el membrete.');
 }
 const clean=s=>Array.from(String(s??'—').normalize('NFC').replace(/\s+/g,' ')).map(c=>{try{normal.encodeText(c);return c;}catch{return '?';}}).join('');
 function wrap(text,width,size=9,font=normal){
  const lines=[];let line='';
  for(const word of clean(text).split(' ')){
   const next=line?line+' '+word:word;
   if(font.widthOfTextAtSize(next,size)<=width){line=next;continue;}
   if(line)lines.push(line);line='';
   for(const c of word){
    if(font.widthOfTextAtSize(line+c,size)>width){lines.push(line);line='';}
    line+=c;
   }
  }lines.push(line);return lines;
 }
 function draw(str,left,top,size=9,font=normal,color=navy,max=W){
  const s=clean(str),len=font.widthOfTextAtSize(s,size);
  page.drawText(s,{x:left,y:top,font,size:len>max?size*max/len:size,color});
 }
 function start(){
  page=doc.addPage([w,h]);if(bg)page.drawPage(bg,{x:0,y:0,width:w,height:h});
  y=h-t.margen;
  draw(t.cabecera,x,y,9,bold,teal,W-114);draw(data.date,w-x-65,y,9);
  draw(t.titulo,x,y-24,18,bold);draw(t.subtitulo,x,y-40,10);
  const scope=wrap(data.scope,W,9,bold);y-=55;
  for(const line of scope){draw(line,x,y,9,bold,teal);y-=12;}
  y-=10;
 }
 function room(n){if(y-n<bottom)start();}
 function heading(label){draw(label,x,y-11,12,bold,teal);y-=22;}
 function table(s,key){
  const n=s.head.length, matrix=data.kind==='consejo'&&key.endsWith('_estructura'), general=data.kind==='consejo'&&key.endsWith('_general');
  const widths=(matrix?[.47,.19,.19,.15]:general?[.72,.28]:data.kind==='consejo'&&key==='resumen'?[.43,.10,.10,.10,.27]:Array(n).fill(1/n)).map(v=>v*W);
  const pos=i=>x+widths.slice(0,i).reduce((a,b)=>a+b,0),sz=n>4?8:9;const width=W/n;
  const head=s.head.map((v,i)=>wrap(v,widths[i]-12,8,bold)),hh=10+10*Math.max(...head.map(v=>v.length));
  function header(){
   if(general){const lines=wrap(s.title,W-18,13,bold);room(20+lines.length*15+hh+30);page.drawRectangle({x,y:y-16-lines.length*15,width:W,height:16+lines.length*15,color:navy});lines.forEach((v,j)=>draw(v,x+9,y-17-j*15,13,bold,white));y-=24+lines.length*15;}else heading(s.title);page.drawRectangle({x,y:y-hh,width:W,height:hh,color:navy});
   head.forEach((a,i)=>a.forEach((v,j)=>draw(v,pos(i)+6,y-12-j*10,8,bold,white)));y-=hh;
  }
  room(hh+55);header();
  if(!s.rows.length){draw('Sin registros para el período.',x+6,y-14);y-=22;}
  s.rows.forEach((r,index)=>{
   const level=matrix?(/^OE\d+ ·/.test(String(r[0]))?1:/^R\d+\.\d+ ·/.test(String(r[0]))?2:/^A\d+\.\d+\.\d+ ·/.test(String(r[0]))?3:4):0;
   const font=level===1||level===2?bold:normal, indent=level?Math.min(18,(level-1)*6):0;
   const cols=r.map((v,i)=>wrap(v,widths[i]-12-(i===0?indent:0),sz,i===0?font:normal));let left=Math.max(...cols.map(c=>c.length)),off=0;
   while(left){
    if(y-bottom<21){start();header();}
    const count=Math.min(left,Math.floor((y-bottom-9)/11));
    if(count<1)throw Error('Reduzca los márgenes de la plantilla.');
    const height=count*11+9;
    if(level===1||level===2||index%2===0)page.drawRectangle({x,y:y-height,width:W,height,color:level===1?L.rgb(.82,.91,.89):level===2?L.rgb(.90,.94,.97):pale});
    if(matrix){page.drawLine({start:{x,y:y-height},end:{x:x+W,y:y-height},thickness:.4,color:L.rgb(.82,.86,.89)});}
    cols.forEach((c,i)=>c.slice(off,off+count).forEach((line,j)=>draw(line,pos(i)+6+(i===0?indent:0),y-13-j*11,sz,i===0?font:normal)));
    const k=s.head.indexOf('Nota');
    if(key==='meses'&&k>=0&&off===0&&Number.isFinite(parseFloat(r[k]))){
     page.drawRectangle({x:x+width*k+48,y:y-13,width:(width-56)*parseFloat(r[k])/100,height:6,color:teal});
    }
    y-=height;left-=count;off+=count;
   }
  });y-=16;
 }
 start();
 if(data.kind==='consejo'){
  room(52);draw('Presupuesto institucional previsto: '+data.total,x,y-13,13,bold,teal);y-=25;
  draw('Presentado por: '+data.name,x,y-10,9,bold);y-=22;
 }
 for(const key of keys)if(key!=='firma'){
  if(data.kind==='consejo'&&(/_general$/.test(key)||key==='aprobacion'))start();
  table(data.sections[key],key);
  if(data.kind==='consejo'&&key==='resumen'){
   room(42);heading('Distribución del presupuesto previsto');
   const max=Math.max(1,...data.chart.map(v=>v.amount));
   for(const v of data.chart){room(42);draw(v.name,x,y-12,10,bold);draw(v.known?'Q '+(v.amount/100).toFixed(2)+(v.partial?' (parcial)':''):'Pendiente',x+W*.65,y-12,9,normal,navy,W*.35);y-=18;page.drawRectangle({x,y:y-8,width:W,height:8,color:pale});if(v.known&&v.amount>0)page.drawRectangle({x,y:y-8,width:W*v.amount/max,height:8,color:teal});y-=20;}
  }
 }
 if(conclusion.trim()){
  room(44);heading('Conclusiones');
  for(const line of wrap(conclusion,W,10)){room(15);draw(line,x,y-10,10);y-=14;}
 }
 if(keys.includes('firma')){
  room(120);heading('Responsable del informe');
  const f=data.profile;
  if(f.data){
   const im=await (f.data.startsWith('data:image/png')?doc.embedPng(f.data):doc.embedJpg(f.data));
   const dim=im.scaleToFit(154,48);page.drawImage(im,{x,y:y-49,...dim});y-=54;
  }
  draw(data.name,x,y-10,10,bold);draw((f.cargo||'Cargo sin registrar')+' · '+data.date,x,y-25);
  if(f.data)draw('Firma gráfica sin certificación digital',x,y-38,8);
 }
 const pages=doc.getPages();pages.forEach((p,i)=>{
  page=p;draw(t.pie,x,t.margen,8,normal,navy,W-100);draw((i+1)+' / '+pages.length,w-x-60,t.margen,9,bold,teal);
 });
 doc.setTitle(clean(t.titulo));return doc.save();
}
if(typeof module!=='undefined')module.exports=report118;
if(typeof document!=='undefined'){
 const box=document.getElementById('build118');
 const filters=document.getElementById('r14filters');if(filters)filters.querySelectorAll('select').forEach(e=>e.addEventListener('change',()=>filters.requestSubmit()));
 if(box&&box.dataset.direct==='1'){
  const data=JSON.parse(box.dataset.report),status=box.querySelector('[role=status]'),buttons=[...box.querySelectorAll('button')],links=[...box.querySelectorAll('a')];let url=null;
  box.addEventListener('input',()=>{if(url)URL.revokeObjectURL(url);url=null;links.forEach(a=>a.hidden=true);status.textContent='';});
  async function generate(preview){const popup=preview?window.open('about:blank','_blank'):null;if(popup)popup.opener=null;buttons.forEach(b=>b.disabled=true);const horizontal=box.querySelector('[name=landscape]').checked;try{status.textContent='Generando PDF…';const bytes=await report118(window.PDFLib,data,Object.keys(data.sections),horizontal,'');if(url)URL.revokeObjectURL(url);url=URL.createObjectURL(new Blob([bytes],{type:'application/pdf'}));links.forEach(a=>a.href=url);if(preview){if(popup)popup.location.href=url;else{links[0].hidden=false;status.textContent='Abre la vista previa mediante el enlace.';return;}}else{links[1].click();}status.textContent=preview?'Vista previa lista':'PDF generado';}catch(e){if(popup)popup.close();status.textContent='No se generó el PDF. '+e.message;}finally{buttons.forEach(b=>b.disabled=false);}}
  box.querySelector('[data-preview]').onclick=()=>generate(true);box.querySelector('[data-download]').onclick=()=>generate(false);
 }else if(box){
  const data=JSON.parse(box.dataset.report),btn=box.querySelector('button'),status=box.querySelector('[role=status]'),links=box.querySelectorAll('a');
  let url,revision=0;
  function reset(){revision++;if(url)URL.revokeObjectURL(url);links.forEach(a=>a.hidden=true);status.textContent='';}
  box.addEventListener('input',reset);
  btn.onclick=async()=>{
   reset();const rev=revision;btn.disabled=true;
   try{
    const keys=Object.keys(data.sections).filter(k=>box.querySelector('[name="'+k+'"]').checked);
    if(!keys.length)throw Error('Seleccione una sección.');
    status.textContent='Generando…';
    const bytes=await report118(window.PDFLib,data,keys,box.querySelector('[name=landscape]').checked,box.querySelector('textarea').value);
    if(rev!==revision)return;
    url=URL.createObjectURL(new Blob([bytes],{type:'application/pdf'}));links.forEach(a=>{a.href=url;a.hidden=false;});
    status.textContent='PDF listo';
   }catch(e){status.textContent='No se generó el PDF. '+e.message;}finally{btn.disabled=false;}
  };
 }
}
