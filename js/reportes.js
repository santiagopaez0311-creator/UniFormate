(()=>{
'use strict';
/* UniFormate · pantalla de reportes (js/reportes.js)
   Muestra el reporte en pantalla, lo exporta a CSV y lo imprime / guarda como PDF.
   Todos los datos vienen de controllers/api/reportes.php (MySQL). */
const $=(s,r=document)=>r.querySelector(s);
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const BASE=(window.UF||{base:''}).base;
const API=`${BASE}/controllers/api/reportes.php`;

const form=$('#rep-form');
if(!form)return;
const err=$('#rep-err'),doc=$('#rep-doc'),tipo=$('#rep-tipo'),btnCsv=$('#rep-csv'),btnPdf=$('#rep-pdf');

/* Fechas por defecto: los últimos 30 días */
const iso=d=>`${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
$('#rep-desde').value=iso(new Date(Date.now()-30*864e5));
$('#rep-hasta').value=iso(new Date());

/* Cada tipo de reporte muestra solo sus filtros */
const filtrosVisibles=()=>document.querySelectorAll('[data-f]').forEach(g=>{g.hidden=!g.dataset.f.split(' ').includes(tipo.value)});

const consulta=(formato)=>{
 const q=new URLSearchParams({tipo:tipo.value,formato});
 if(tipo.value==='precios'){
  if($('#rep-prenda').value)q.set('prenda',$('#rep-prenda').value);
  if($('#rep-programa').value)q.set('programa',$('#rep-programa').value);
 }else{
  q.set('desde',$('#rep-desde').value);
  q.set('hasta',$('#rep-hasta').value);
 }
 return q.toString();
};

const pedir=async formato=>{
 const r=await fetch(`${API}?${consulta(formato)}`,{credentials:'same-origin'});
 let j={};try{j=await r.json()}catch{}
 if(!r.ok||j.ok===false)throw new Error(j.error||`Error del servidor (${r.status})`);
 return j.data;
};

const fmt=(c,v)=>{
 if(v==null||v==='')return '—';
 if(c.t==='money')return '$'+Number(v).toLocaleString('es-CO');
 if(c.t==='num')return Number(v).toLocaleString('es-CO');
 if(c.t==='date')return esc(String(v).split('-').reverse().join('/'));
 if(c.t==='datetime'){const [d,h]=String(v).split(' ');return esc(d.split('-').reverse().join('/')+' '+(h||'').slice(0,5))}
 return esc(v);
};

let opcionesListas=false;
const llenarOpciones=o=>{
 if(opcionesListas)return;opcionesListas=true;
 $('#rep-prenda').insertAdjacentHTML('beforeend',o.prendas.map(x=>`<option>${esc(x)}</option>`).join(''));
 $('#rep-programa').insertAdjacentHTML('beforeend',o.programas.map(x=>`<option>${esc(x)}</option>`).join(''));
};

const pintar=d=>{
 $('#rep-titulo').textContent=d.titulo;
 $('#rep-meta').textContent=`Generado el ${d.generado} por ${d.generado_por}`;
 $('#rep-filtros-txt').textContent=Object.entries(d.filtros).map(([k,v])=>`${k}: ${v}`).join(' · ');
 const cls=c=>(c.t==='text'||c.t==='datetime')?'':'num';
 $('#rep-tabla').innerHTML=
  `<thead><tr>${d.columnas.map(c=>`<th class="${cls(c)}">${esc(c.label)}</th>`).join('')}</tr></thead>`+
  `<tbody>${d.filas.map(f=>`<tr>${d.columnas.map(c=>`<td class="${cls(c)}">${fmt(c,f[c.k])}</td>`).join('')}</tr>`).join('')||`<tr><td colspan="${d.columnas.length}">No hay datos para estos filtros.</td></tr>`}</tbody>`;
 $('#rep-pie').textContent=`${d.total} registro(s) · UniFormate`;
 doc.hidden=false;
 btnCsv.disabled=btnPdf.disabled=false;
};

const generar=async()=>{
 err.textContent='';
 try{const d=await pedir('json');llenarOpciones(d.opciones);pintar(d)}
 catch(x){err.textContent=x.message;doc.hidden=true;btnCsv.disabled=btnPdf.disabled=true}
};

form.onsubmit=e=>{e.preventDefault();generar()};
tipo.onchange=()=>{filtrosVisibles();doc.hidden=true;btnCsv.disabled=btnPdf.disabled=true;err.textContent=''};
btnCsv.onclick=()=>{location.href=`${API}?${consulta('csv')}`};                 // descarga el CSV
btnPdf.onclick=async()=>{try{await pedir('pdf')}catch{}window.print()};          // registra y abre "Guardar como PDF"

filtrosVisibles();
generar();
})();