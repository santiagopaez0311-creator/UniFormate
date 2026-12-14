(()=>{
'use strict';
/* ============================================================
   UniFormate - front-end. Todo el dato viene de la API PHP + MySQL
   (controllers/api/*.php). La sesión vive en PHP; aquí solo se pinta.
   ============================================================ */
const $=(s,r=document)=>r.querySelector(s);
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const clean=s=>String(s??'').replace(/<[^>]*>?/g,'').replace(/[<>]/g,'').trim().slice(0,500);
const UF=window.UF||{base:'',user:null},BASE=UF.base,u=UF.user,page=document.body.dataset.page;
const VIEW=p=>`${BASE}/views/${p}.php`;
const money=n=>n==null?'—':'$'+Number(n).toLocaleString('es-CO');
const stars=n=>'★'.repeat(n)+'☆'.repeat(5-n);

/* ===== Llamadas a la API ===== */
const api=async(file,{method='GET',query,body}={})=>{
 const qs=query?'?'+new URLSearchParams(Object.entries(query).filter(([,v])=>v!==''&&v!=null&&v!==false)):'';
 const r=await fetch(`${BASE}/controllers/api/${file}.php${qs}`,{method,credentials:'same-origin',headers:body?{'Content-Type':'application/json'}:{},body:body?JSON.stringify(body):undefined});
 let j={};try{j=await r.json()}catch{}
 if(!r.ok||j.ok===false)throw new Error(j.error||`Error del servidor (${r.status})`);
 return j.data;
};

/* ===== Ventanas de aviso y confirmación (reemplazan a alert / confirm del navegador) ===== */
let _uf=null,_cola=Promise.resolve();
const _ventana=o=>new Promise(res=>{
 if(!_uf){
  document.body.insertAdjacentHTML('beforeend',`<dialog id="uf-dlg" class="perfil-dlg aviso-dlg"><div class="perfil-lado izq" aria-hidden="true"><i class="fa-solid fa-shirt"></i><i class="fa-solid fa-scissors"></i><i class="fa-solid fa-tags"></i></div><div class="perfil-lado der" aria-hidden="true"><i class="fa-solid fa-star"></i><i class="fa-solid fa-user-graduate"></i><i class="fa-solid fa-shield-halved"></i></div><div class="aviso-box" id="uf-box"><div class="aviso-icono" id="uf-ico"></div><h3 id="uf-tit"></h3><p id="uf-txt"></p><div class="aviso-acciones"><button class="btn btn-light" type="button" id="uf-no"></button><button class="btn" type="button" id="uf-si"></button></div></div></dialog>`);
  _uf=$('#uf-dlg');
  $('#uf-si').onclick=()=>_uf.close('si');
  $('#uf-no').onclick=()=>_uf.close('no');
  _uf.addEventListener('click',e=>{if(e.target===_uf)_uf.close('no')});   // clic en el fondo = cancelar
 }
 $('#uf-box').classList.toggle('peligro',!!o.peligro);
 $('#uf-ico').innerHTML=`<i class="fa-solid ${o.icono}"></i>`;
 $('#uf-tit').textContent=o.titulo;$('#uf-txt').textContent=o.texto;
 const si=$('#uf-si'),no=$('#uf-no');
 si.textContent=o.aceptar;si.className='btn '+(o.peligro?'btn-danger':'btn-primary');
 no.textContent=o.cancelar||'';no.hidden=!o.cancelar;
 _uf.returnValue='';
 _uf.addEventListener('close',()=>res(_uf.returnValue==='si'),{once:true});
 _uf.showModal();
 (o.cancelar&&o.peligro?no:si).focus();   // en acciones delicadas el foco queda en "Cancelar"
});
// Van en fila: nunca se abren dos ventanas a la vez
const _mostrar=o=>{const p=_cola.then(()=>_ventana(o));_cola=p.catch(()=>{});return p};
const avisar=(texto,titulo='Aviso',icono='fa-circle-info')=>_mostrar({icono,titulo,texto,aceptar:'Entendido'});
const confirmar=(texto,{titulo='Confirma la acción',aceptar='Aceptar',cancelar='Cancelar',peligro=false}={})=>
 _mostrar({icono:peligro?'fa-triangle-exclamation':'fa-circle-question',titulo,texto,aceptar,cancelar,peligro});


/* ===== Tema claro / oscuro ===== */
const root=document.documentElement;
const paint=t=>{root.dataset.theme=t;document.querySelectorAll('#theme i').forEach(i=>i.className='fa-solid '+(t==='dark'?'fa-sun':'fa-moon'))};
paint(localStorage.getItem('uf_theme')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'));
const bindTheme=()=>{const b=$('#theme');if(!b)return;paint(root.dataset.theme);b.onclick=()=>{const t=root.dataset.theme==='dark'?'light':'dark';localStorage.setItem('uf_theme',t);paint(t)}};

/* ===== Constantes ===== */
const PRENDAS=['Overol','Chaqueta','Bata','Pantalón','Botas','Camisa'],PROGS=['ADSO','Salud','Mantenimiento','General'],CALIDADES=['Standard','Alta','Premium'];
const wa=e=>{let d=String(e.whatsapp||'').replace(/\D/g,'');if(d.length===10)d='57'+d;return d?`https://wa.me/${d}?text=${encodeURIComponent('Hola '+e.nombre+', vi sus uniformes en UniFormate y quiero cotizar.')}`:'#'};

/* ===== LOGIN: la lógica de esta pantalla vive en js/login.js ===== */
if(page==='login'){bindTheme();return}

/* ===== Permisos de navegación por rol (el servidor también las protege) ===== */
const PAGES={
 anon:['index','comparador','empresas','resenas','nosotros','contacto'],
 Cliente:['index','comparador','empresas','resenas','nosotros','contacto','panel'],
 Empresa:['index','comparador','empresas','resenas','panel'],
  Administrador:['index','comparador','empresas','resenas','nosotros','contacto','panel','reportes']};
const LABEL={index:'Catálogo',comparador:'Comparador',empresas:'Empresas',nosotros:'Nosotros',contacto:'Contáctanos',resenas:'Reseñas',reportes:'Reportes'};
const PANEL={Cliente:'Mis reseñas',Empresa:'Mi empresa',Administrador:'Administración'};
const DESC={Cliente:'Compara uniformes y deja tus reseñas.',Empresa:'Actualiza tus prendas, precios y datos de contacto en tu panel.',Administrador:'Gestiona usuarios, empresas y prendas, y modera reseñas.'};
const perm=PAGES[u?u.rol:'anon'];

/* ===== Encabezado y pie ===== */
document.body.insertAdjacentHTML('afterbegin',`<header class="header"><div class="container header-container">
<a href="${VIEW('index')}" class="brand"><div class="brand-logo"><img src="${BASE}/public/img/logo-uniformate-web.png" alt="Logo UniFormate"></div><div class="brand-text"><div class="brand-title">UniFormate</div><div class="brand-subtitle">SENA UNIFORMES</div></div></a>
<nav class="nav" id="nav" aria-label="Navegación principal"><ul class="nav-list">${perm.map(p=>`<li><a href="${VIEW(p)}" class="nav-link ${p===page?'active':''}">${p==='panel'?(u?PANEL[u.rol]:'Panel'):LABEL[p]}</a></li>`).join('')}</ul></nav>
<div class="header-actions"><form class="hdr-search" id="hs" role="search"><input id="hs-q" type="search" placeholder="Buscar uniformes..." aria-label="Buscar uniformes"></form>
${u?`<span class="user-chip"><i class="fa-solid fa-user"></i> ${esc(u.nombre.split(' ')[0])}${u.rol==='Cliente'?'':' · '+esc(u.rol)}</span>`:''}
${u?'<button class="btn btn-sm btn-light" id="perfil-btn" type="button"><i class="fa-solid fa-user-pen"></i> Mi perfil</button>':''}
<button class="icon-btn" id="theme" type="button" aria-label="Cambiar tema claro u oscuro"><i class="fa-solid fa-moon"></i></button>
${u?'<button class="btn btn-sm btn-light" id="logout" type="button">Salir</button>':`<a class="btn btn-sm btn-light" href="${VIEW('login')}">Ingresar</a>`}
<button class="icon-btn mobile-menu-btn" id="menu-toggle" type="button" aria-label="Abrir menú"><i class="fa-solid fa-bars"></i></button></div></div></header>`);
document.body.insertAdjacentHTML('beforeend','<footer class="footer"><div class="container footer-content"><div class="logo-name">UniFormate</div><p class="copyright">© 2026 UniFormate. Todos los derechos reservados.</p></div></footer>');
bindTheme();
if(u)$('#logout').onclick=async()=>{try{await api('auth',{method:'POST',query:{accion:'logout'}})}catch{}sessionStorage.removeItem('uf_cmp');location.replace(VIEW('index')+'?t='+Date.now())};$('#menu-toggle').onclick=()=>$('#nav').classList.toggle('open');
$('#hs').onsubmit=e=>{e.preventDefault();const v=clean($('#hs-q').value);
 if(page==='index')document.dispatchEvent(new CustomEvent('uf-search',{detail:v}));else location.href=VIEW('index')+'?q='+encodeURIComponent(v)};

/* ===== Mi perfil (ver, editar, eliminar cuenta) ===== */
if(u){
 document.body.insertAdjacentHTML('beforeend',`<dialog id="perfil-dlg" class="perfil-dlg"><div class="perfil-lado izq" aria-hidden="true"><i class="fa-solid fa-shirt"></i><i class="fa-solid fa-scissors"></i><i class="fa-solid fa-tags"></i></div><div class="perfil-lado der" aria-hidden="true"><i class="fa-solid fa-star"></i><i class="fa-solid fa-user-graduate"></i><i class="fa-solid fa-shield-halved"></i></div><form id="perfil-form" novalidate>
 <h3>Mi perfil</h3><p><small>Aquí puedes actualizar tu nombre, correo o contraseña.</small></p>
 <p class="error-message" id="perfil-err" role="alert"></p>
 <div class="form-group"><label for="p-nombre">Nombre completo</label><input id="p-nombre" maxlength="100"></div>
 <div class="form-group"><label for="p-mail">Correo</label><input id="p-mail" type="email" maxlength="100"></div>
 <div class="form-group"><label for="p-tel">Teléfono</label><input id="p-tel" type="tel" maxlength="20"></div>
 <div class="form-group"><label for="p-new">Nueva contraseña (vacío = no cambiar)</label><input id="p-new" type="password" autocomplete="new-password" maxlength="72"></div>
 <div class="form-group"><label for="p-pass">Contraseña actual (obligatoria)</label><input id="p-pass" type="password" autocomplete="current-password"></div>
 ${u.rol==='Cliente'?'':`<p><small>Tu rol: <strong>${esc(u.rol)}</strong></small></p>`}
 <div class="perfil-acciones"><button class="btn btn-sm">Guardar cambios</button><button class="btn btn-sm btn-light" type="button" id="perfil-cerrar">Cerrar</button>${u.rol==='Cliente'?'<button class="btn btn-sm btn-danger" type="button" id="perfil-borrar">Eliminar mi cuenta</button>':''}</div>
 </form></dialog>`);
 const dlg=$('#perfil-dlg'),pe=$('#perfil-err');
 $('#perfil-btn').onclick=async()=>{pe.textContent='';
  try{const d=await api('auth',{query:{accion:'perfil'}});
   $('#p-nombre').value=d.nombre;$('#p-mail').value=d.correo;$('#p-tel').value=d.telefono||'';
   $('#p-new').value='';$('#p-pass').value='';dlg.showModal()}
  catch(x){avisar(x.message,'Algo salió mal','fa-circle-exclamation')}};
 // Cerrar: botón "Cerrar" o clic en el fondo (Esc también funciona)
 dlg.addEventListener('click',e=>{if(e.target===dlg||e.target.closest('#perfil-cerrar'))dlg.close()});
 $('#perfil-form').onsubmit=async e=>{e.preventDefault();pe.textContent='';
  const nombre=$('#p-nombre').value.replace(/\s+/g,' ').trim();
  if(!/^\p{L}+(?:[ '-]\p{L}+)*$/u.test(nombre))return pe.textContent='⚠ El nombre solo puede contener letras.';
  if(!$('#p-pass').value)return pe.textContent='Escribe tu contraseña actual para guardar.';
  try{await api('auth',{method:'POST',query:{accion:'actualizar'},body:{nombre,correo:$('#p-mail').value.trim(),telefono:$('#p-tel').value.trim(),contrasena_nueva:$('#p-new').value,contrasena_actual:$('#p-pass').value}});
   location.reload()}
  catch(x){pe.textContent=x.message}};
 const bor=$('#perfil-borrar');
 if(bor)bor.onclick=async()=>{pe.textContent='';
  const p=$('#p-pass').value;
  if(!p)return pe.textContent='Escribe tu contraseña actual para eliminar tu cuenta.';
  if(!await confirmar('Tu cuenta quedará desactivada y ya no podrás iniciar sesión. Tus reseñas se conservan.',{titulo:'Desactivar mi cuenta',aceptar:'Desactivar',peligro:true}))return;
  try{await api('auth',{method:'POST',query:{accion:'eliminar_cuenta'},body:{contrasena_actual:p}});location.href=VIEW('index')}
  catch(x){pe.textContent=x.message}};
}

/* ===== CRUD genérico (panel). Cada módulo define load/save/remove contra la API ===== */
function crud(el,o){
 let editing=null,rows=[];
 const can=(f,r)=>typeof f==='function'?f(r):!!f;
 const opts=f=>f.options.map(([v,l])=>`<option value="${esc(v)}">${esc(l)}</option>`).join('');
 const field=f=>`<div class="form-group"><label>${f.label}</label>${f.options?`<select name="${f.k}">${f.opt?'<option value="">—</option>':''}${opts(f)}</select>`:`<input name="${f.k}" type="${f.type||'text'}"${f.type==='number'?' min="0"':''}${f.type==='password'?' autocomplete="new-password"':''}>`}</div>`;
 async function draw(msg='',ok=false){
  try{rows=await o.load()}catch(e){el.innerHTML=`<p class="error-message">${esc(e.message)}</p>`;return}
  el.innerHTML=`<div class="crud"><div class="crud-head"><h3>${o.title}</h3>${can(o.add)?'<button class="btn btn-sm" data-a="new" type="button">+ Nuevo</button>':''}</div>
<p class="${ok?'form-feedback success':'error-message'}" id="crud-msg" ${ok?'style="display:block"':''}>${esc(msg)}</p>
<form class="crud-form" hidden novalidate>${o.fields.map(field).join('')}<p class="error-message"></p><div class="crud-acciones"><button class="btn btn-sm">Guardar</button><button type="button" class="btn btn-sm btn-light" data-a="cancel">Cancelar</button></div></form>
<div class="table-wrapper"><table><thead><tr>${o.cols.map(c=>`<th>${c.label}</th>`).join('')}<th></th></tr></thead><tbody>${rows.map(r=>`<tr>${o.cols.map(c=>`<td>${c.fmt?c.fmt(r):esc(r[c.k])}</td>`).join('')}<td class="acts">${can(o.edit,r)?`<button class="btn btn-sm btn-light" data-a="edit" data-id="${r.id}">Editar</button>`:''}${(o.extra||[]).map(x=>`<button class="btn btn-sm btn-light" data-a="x-${x.id}" data-id="${r.id}">${x.label}</button>`).join('')}${can(o.del,r)?`<button class="btn btn-sm btn-danger" data-a="del" data-id="${r.id}">${o.delLabel||'Eliminar'}</button>`:''}</td></tr>`).join('')||`<tr><td colspan="${o.cols.length+1}">Sin registros.</td></tr>`}</tbody></table></div></div>`;
 }
 el.onclick=async e=>{
  const b=e.target.closest('[data-a]');if(!b)return;
  const a=b.dataset.a,id=+b.dataset.id,f=$('.crud-form',el);
  if(a==='new'){editing=null;f.reset();f.hidden=false}
  else if(a==='cancel')f.hidden=true;
  else if(a==='edit'){const r=rows.find(x=>x.id===id);editing=id;f.hidden=false;o.fields.forEach(c=>f.elements[c.k].value=c.type==='password'?'':(r[c.k]??''))}
  else if(a.startsWith('x-')){const x=o.extra.find(z=>'x-'+z.id===a);try{await x.run(id);await draw(x.ok||'Listo.',true)}catch(x2){await draw(x2.message)}}
  else if(a==='del'&&await confirmar(o.delMsg||'¿Eliminar este registro?',{titulo:'Confirma la acción',aceptar:o.delLabel||'Eliminar',peligro:true})){
   try{await o.remove(id);await draw(o.delOk||'Registro eliminado.',true)}catch(x){await draw(x.message)}}
 };
 el.onsubmit=async e=>{
  e.preventDefault();const f=e.target,v={};let bad=false;
  o.fields.forEach(c=>{
   const raw=c.type==='password'?f.elements[c.k].value:clean(f.elements[c.k].value);
   if(!raw&&c.onlyNew&&editing)return;           // contraseña vacía al editar = no cambiar
   if(!raw&&!c.opt&&!(c.onlyNew&&editing))bad=true;
   v[c.k]=raw===''?null:(c.type==='number'||c.num?Number(raw):raw)});
  if(bad)return $('.error-message',f).textContent='Completa todos los campos.';
  try{await o.save(v,editing);editing=null;await draw('Guardado correctamente.',true)}
  catch(x){$('.error-message',f).textContent=x.message}
 };
 draw();
}
const msgCfg={title:'Mensajes de contacto',load:()=>api('contacto'),
 cols:[{k:'nombre',label:'Nombre'},{k:'correo',label:'Correo'},{k:'mensaje',label:'Mensaje'},{k:'fecha',label:'Fecha'}],fields:[],del:true,
 remove:id=>api('contacto',{method:'DELETE',query:{id}})};

/* ===== PÁGINAS ===== */
const PG={
 /* Catálogo + búsqueda y filtro (frontend -> PHP -> MySQL -> JSON -> pantalla) */
 async index(){
  const q=$('#q'),pr=$('#prog'),box=$('#lista');
  q.value=clean(new URLSearchParams(location.search).get('q')||'');
      $('#welcome').innerHTML=u?`Hola, <strong>${esc(u.nombre)}</strong>${u.rol==='Cliente'?'':` (${esc(u.rol)})`}. ${DESC[u.rol]} <button class="btn btn-sm" id="welcome-perfil" type="button"><i class="fa-solid fa-user-pen"></i> Actualizar mis datos</button>`:`Estás viendo UniFormate como visitante. <a href="${VIEW('login')}">Ingresa o crea tu cuenta</a> para dejar reseñas.`;
  const wp=$('#welcome-perfil');if(wp)wp.onclick=()=>$('#perfil-btn').click();
  let sel=JSON.parse(sessionStorage.getItem('uf_cmp')||'[]');
  const bar=()=>{const b=$('#cmp-bar');b.hidden=!sel.length;b.innerHTML=`${sel.length} empresa(s) seleccionada(s). ${sel.length>=2?`<a class="btn btn-sm" href="${VIEW('comparador')}">Ir al comparador</a>`:'Selecciona al menos 2 para comparar.'}`};
  const EMP={};
  try{(await api('empresas')).forEach(e=>EMP[e.id]=e)}catch(x){box.innerHTML=`<p class="no-results">${esc(x.message)}</p>`;return}
  const card=(e,ps)=>`<article class="company-card"><div class="card-header"><div class="company-brand"><div class="avatar">${esc(e.nombre[0])}</div><div><h3>${esc(e.nombre)}</h3><p>${esc(e.slogan)}</p></div></div>
<label class="badge cmp"><input type="checkbox" data-c="${e.id}"${sel.includes(e.id)?' checked':''}> Comparar</label></div>
<ul class="uni-list">${ps.map(p=>`<li><span>${esc(p.prenda)} <small>· ${esc(p.programa)} · ${esc(p.tela)} · ${esc(p.calidad)}</small></span><strong class="price">${money(p.precio)}</strong></li>`).join('')}</ul>
<div class="price-location"><div class="location"><i class="fa-solid fa-location-dot"></i> ${esc(e.ubicacion)}</div><div class="rating">★ ${e.calificacion??'—'} <small>(${e.n_resenas})</small></div></div>
<div class="price-location"><small><i class="fa-solid fa-truck"></i> Entrega: ${esc(e.entrega)} días</small><small><i class="fa-solid fa-phone"></i> ${esc(e.telefono)}</small></div>
<a class="btn btn-block btn-wa" href="${wa(e)}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Cotizar por WhatsApp</a>
<a class="btn btn-block btn-light" href="${VIEW('resenas')}?e=${e.id}" style="margin-top:8px">Ver reseñas</a></article>`;
  let seq=0;
  const draw=async()=>{
   const mine=++seq;
   try{
    const ps=await api('productos',{query:{q:clean(q.value),programa:pr.value}});
    if(mine!==seq)return;
    const by={};ps.forEach(p=>(by[p.empresaId]??=[]).push(p));
    const html=Object.keys(by).map(id=>EMP[id]?card(EMP[id],by[id]):'').join('');
    box.innerHTML=html||'<p class="no-results">No encontramos uniformes con esa búsqueda.</p>';
   }catch(x){box.innerHTML=`<p class="no-results">${esc(x.message)}</p>`}
  };
  box.onchange=e=>{const c=+e.target.dataset.c;if(!c)return;
   if(e.target.checked){if(sel.length>=4){e.target.checked=false;return avisar('Puedes comparar máximo 4 empresas a la vez.','Límite alcanzado','fa-scale-balanced')}sel.push(c)}else sel=sel.filter(x=>x!==c);
   sessionStorage.setItem('uf_cmp',JSON.stringify(sel));bar()};
  let t;q.oninput=()=>{clearTimeout(t);t=setTimeout(draw,250)};pr.onchange=draw;
  document.addEventListener('uf-search',e=>{q.value=e.detail;draw()});
  draw();bar();
 },

 /* Listado de empresas */
 async empresas(){
  const box=$('#lista'),E=await api('empresas');
  box.innerHTML=E.map(e=>`<article class="company-card"><div class="card-header"><div class="company-brand"><div class="avatar">${esc(e.nombre[0])}</div><div><h3>${esc(e.nombre)}</h3><p>${esc(e.slogan)}</p></div></div></div>
<p>${esc(e.descripcion)}</p>
<div class="price-location"><div class="location"><i class="fa-solid fa-location-dot"></i> ${esc(e.ubicacion)}</div><div class="rating">★ ${e.calificacion??'—'} <small>(${e.n_resenas})</small></div></div>
<div class="price-location"><small><i class="fa-solid fa-truck"></i> Entrega: ${esc(e.entrega)} días</small><small><i class="fa-solid fa-phone"></i> ${esc(e.telefono)}</small></div>
<a class="btn btn-block" href="${VIEW('index')}?q=${encodeURIComponent(e.nombre)}">Ver catálogo</a>
<a class="btn btn-block btn-wa" href="${wa(e)}" target="_blank" rel="noopener" style="margin-top:8px"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a></article>`).join('')||'<p class="no-results">Aún no hay empresas.</p>';
 },

 /* Comparador: 2 a 4 empresas -> diferencia de precio, tela, calidad, calificación, entrega */
 async comparador(){
  const chips=$('#chips'),out=$('#tabla'),res=$('#resumen');
  const EMP=await api('empresas');
  let sel=JSON.parse(sessionStorage.getItem('uf_cmp')||'[]').filter(id=>EMP.some(e=>e.id===id));
  const save=()=>sessionStorage.setItem('uf_cmp',JSON.stringify(sel));
  chips.innerHTML=EMP.map(e=>`<label class="badge cmp"><input type="checkbox" data-c="${e.id}"${sel.includes(e.id)?' checked':''}> ${esc(e.nombre)}</label>`).join('');
  const row=(l,cells)=>`<tr><td><strong>${l}</strong></td>${cells.map(([t,b])=>`<td${b?' class="best"':''}>${t}</td>`).join('')}</tr>`;
  const diff=(i,p)=>{if(!p.comparable)return '';
   if(i.mejor_precio)return '<small class="diff-best">✔ Más económico</small>';
   if(i.diferencia===0)return '<small class="diff-eq">Mismo precio</small>';
   return `<small class="diff-up">+${money(i.diferencia)} (+${i.diferencia_pct}%) frente al más barato</small>`};

  /* Ficha del local: foto, dirección, horario, pago y cómo llegar */
  const fichaBox=()=>{let b=$('#ficha');if(!b){out.insertAdjacentHTML('afterend','<div id="ficha"></div>');b=$('#ficha')}return b};
  const mapa=e=>e.maps_url||`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent((e.ubicacion||'')+(/bogot/i.test(e.ubicacion||'')?'':', Bogotá, Colombia'))}`;
  const ficha=id=>{const e=EMP.find(x=>x.id===id);if(!e)return;
   const foto=e.foto_local?`${BASE}/public/img/empresas/${encodeURIComponent(e.foto_local)}`:'';
   const b=fichaBox();
   b.innerHTML=`<article class="ficha"><div class="ficha-foto"><div class="ficha-img"><div class="ficha-vacia"><i class="fa-solid fa-store"></i><span>Foto del local próximamente</span></div>${foto?`<img src="${foto}" alt="Local de ${esc(e.nombre)}" onerror="this.remove()">`:''}</div></div>
<div class="ficha-info"><h3>${esc(e.nombre)}</h3>
<p><i class="fa-solid fa-location-dot"></i><span>${esc(e.ubicacion)}</span></p>
${e.horario?`<p><i class="fa-regular fa-clock"></i><span>${esc(e.horario)}</span></p>`:''}
${e.metodo_pago?`<p><i class="fa-solid fa-wallet"></i><span>${esc(e.metodo_pago)}</span></p>`:''}
<p><i class="fa-solid fa-phone"></i><span>${esc(e.telefono)}</span></p>
<p><i class="fa-solid fa-truck"></i><span>Entrega: ${esc(e.entrega)} días</span></p>
<div class="ficha-acc"><a class="btn" href="${mapa(e)}" target="_blank" rel="noopener"><i class="fa-solid fa-route"></i> Cómo llegar</a><a class="btn btn-wa" href="${wa(e)}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a><a class="btn btn-light" href="${VIEW('resenas')}?e=${e.id}">Ver reseñas</a></div></div></article>`;
   b.scrollIntoView({behavior:'smooth',block:'center'})};

  const render=d=>{
   const E=d.empresas,n=E.length,R=d.resumen;
   res.innerHTML=`<div class="summary">${[['fa-tag','Más económica',R.mas_economica],['fa-medal','Mejor calidad',R.mejor_calidad],['fa-star','Mejor calificada',R.mejor_calificada],['fa-truck','Entrega más rápida',R.entrega_rapida]].map(([i,t,x])=>`<div class="sum-card"><i class="fa-solid ${i}"></i><small>${t}</small><strong>${x?esc(x.nombre):'Empate / sin datos'}</strong>${x&&x.detalle?`<span>${esc(x.detalle)}</span>`:''}</div>`).join('')}</div>`;
   let h=`<table><thead><tr><th>Característica</th>${E.map(e=>`<th>${esc(e.nombre)}</th>`).join('')}</tr></thead><tbody>`;
   h+=row('Calificación',E.map(e=>[e.calificacion!=null?`★ ${e.calificacion} (${e.n_resenas})`:'Sin reseñas',e.mejor_calificacion]));
   h+=row('Calidad general',E.map(e=>[esc(e.calidad_general),e.mejor_calidad_general]));
   h+=row('Tiempo de entrega',E.map(e=>[`${esc(e.entrega)} días`,e.entrega_mas_rapida]));
   h+=row('Ubicación',E.map(e=>[esc(e.ubicacion),false]));
   d.prendas.forEach(p=>{
    h+=`<tr class="grp"><td colspan="${n+1}">${esc(p.prenda)}${p.comparable?'':' <span class="tag">solo una empresa la ofrece</span>'}</td></tr>`;
    h+=row('Precio',p.items.map(i=>i?[`<span class="pr">${money(i.precio)}</span>${diff(i,p)}`,i.mejor_precio]:['No lo ofrece',false]));
    h+=row('Tela',p.items.map(i=>i?[esc(i.tela),false]:['—',false]));
    h+=row('Calidad',p.items.map(i=>i?[esc(i.calidad),i.mejor_calidad]:['—',false]));
   });
   h+=row('Contacto',E.map(e=>[`<a class="btn btn-sm btn-wa" target="_blank" rel="noopener" href="${wa(e)}">WhatsApp</a> <button class="btn btn-sm" type="button" data-ficha="${e.id}"><i class="fa-solid fa-location-dot"></i> Ver local</button>`,false]));
   out.innerHTML=h+'</tbody></table>';
   fichaBox().innerHTML='<p class="ficha-hint no-print"><i class="fa-solid fa-circle-info"></i> Elige tu empresa y pulsa «Ver local» para ver su foto y cómo llegar. <button class="btn btn-sm" type="button" id="cmp-print"><i class="fa-solid fa-file-pdf"></i> Imprimir / PDF</button></p>';
   $('#cmp-print').onclick=()=>window.print();
  };
  const table=async()=>{
   if(sel.length<2){res.innerHTML='';fichaBox().innerHTML='';out.innerHTML='<p class="no-results">Selecciona de 2 a 4 empresas para comparar.</p>';return}
   try{render(await api('comparar',{query:{empresas:sel.join(',')}}))}
   catch(x){res.innerHTML='';out.innerHTML=`<p class="no-results">${esc(x.message)}</p>`}
  };
  out.onclick=e=>{const b=e.target.closest('[data-ficha]');if(b)ficha(+b.dataset.ficha)};
  chips.onchange=e=>{const c=+e.target.dataset.c;if(!c)return;
   if(e.target.checked){if(sel.length>=4){e.target.checked=false;return avisar('Puedes comparar máximo 4 empresas a la vez.','Límite alcanzado','fa-scale-balanced')}sel.push(c)}else sel=sel.filter(x=>x!==c);
   save();table()};
  table();
 },

 nosotros(){},

 contacto(){
  const f=$('#contact-form'),fb=$('#contact-feedback');
  const admin=u&&u.rol==='Administrador';
  if(u)f.nombre.value=u.nombre,f.email.value=u.correo;
  f.onsubmit=async e=>{e.preventDefault();
   try{const r=await api('contacto',{method:'POST',body:{nombre:clean(f.nombre.value),correo:clean(f.email.value),mensaje:clean(f.mensaje.value)}});
    fb.className='form-feedback success';fb.textContent=r.mensaje;f.mensaje.value='';
    if(admin)crud($('#msgs'),msgCfg)}
   catch(x){fb.className='form-feedback error';fb.textContent=x.message}};
  if(admin)crud($('#msgs'),msgCfg);
 },

 /* Reseñas (1-5 estrellas; una por empresa, regla de la BD) */
 async resenas(){
  let fe=+new URLSearchParams(location.search).get('e')||0,editId=0,RS=[];
  const EMP=await api('empresas'),fs=$('#fil'),opts=EMP.map(e=>`<option value="${e.id}">${esc(e.nombre)}</option>`).join('');
  fs.innerHTML='<option value="0">Todas las empresas</option>'+opts;fs.value=fe;
  const esCliente=!!u&&u.rol==='Cliente';
  const can=r=>u&&(u.rol==='Administrador'||r.autorId===u.id);
  const mia=r=>esCliente&&r.autorId===u.id;
  const f=$('#review-form'),fb=$('#form-feedback'),err=$('#r-err'),btn=f?f.querySelector('button'):null;
  const list=async()=>{
   RS=await api('calificaciones',{query:{empresa:fe}});
   $('#cards').innerHTML=RS.map(r=>`<div class="user-review"><div class="review-user-header"><strong>${esc(r.nombre)} <small>→ ${esc(r.empresa)}</small></strong><div class="stars" aria-label="${r.rating} estrellas">${stars(r.rating)}</div></div><p>${esc(r.texto)}</p><p>${esc(r.fecha)}${mia(r)?` · <button class="btn btn-sm btn-light" data-e="${r.id}">Editar</button>`:''}${can(r)?` · <button class="btn btn-sm btn-danger" data-d="${r.id}">Eliminar</button>`:''}</p></div>`).join('')||'<p>Aún no hay reseñas.</p>';
  };
  const salir=()=>{editId=0;if(!f)return;f.reset();$('#r-emp').disabled=false;btn.textContent='Enviar reseña'};
  const editar=id=>{const r=RS.find(x=>x.id===id);if(!r)return;
   editId=id;$('#r-emp').value=r.empresaId;$('#r-emp').disabled=true;
   const st=f.querySelector(`input[name=star][value="${r.rating}"]`);if(st)st.checked=true;
   $('#r-txt').value=r.texto;btn.textContent='Guardar cambios';
   err.textContent='';fb.className='form-feedback';fb.textContent='Estás editando tu reseña.';
   $('#form-box').scrollIntoView({behavior:'smooth'})};
  fs.onchange=()=>{fe=+fs.value;list()};
  $('#cards').onclick=async e=>{const b=e.target.closest('button');if(!b)return;
   if(b.dataset.e)return editar(+b.dataset.e);
   const id=+b.dataset.d;
   if(id&&await confirmar('Tu reseña dejará de verse, pero se conserva en la base de datos.',{titulo:'Eliminar reseña',aceptar:'Eliminar',peligro:true})){try{await api('calificaciones',{method:'DELETE',query:{id}});if(editId===id)salir();list()}catch(x){avisar(x.message,'Algo salió mal','fa-circle-exclamation')}}};
  await list();
  if(!esCliente){
   $('#form-box').innerHTML=u?'<p>Solo los aprendices (rol Cliente) pueden dejar reseñas.</p>':`<p><a href="${VIEW('login')}">Inicia sesión</a> para dejar tu reseña.</p>`;return}
  $('#r-emp').innerHTML=opts;if(fe)$('#r-emp').value=fe;
  f.onsubmit=async e=>{e.preventDefault();err.textContent='';fb.className='form-feedback';fb.textContent='';
   const st=f.querySelector('input[name=star]:checked');
   if(!st)return err.textContent='Elige una calificación de 1 a 5 estrellas.';
   const texto=clean($('#r-txt').value);
   if(texto.length<10)return err.textContent='El comentario debe tener al menos 10 caracteres.';
   try{
    if(editId)await api('calificaciones',{method:'PUT',query:{id:editId},body:{puntuacion:+st.value,comentario:texto}});
    else await api('calificaciones',{method:'POST',body:{id_empresa:+$('#r-emp').value,puntuacion:+st.value,comentario:texto}});
    const edito=!!editId;salir();fb.className='form-feedback success';fb.textContent=edito?'Reseña actualizada.':'¡Gracias por tu reseña!';list()}
   catch(x){err.textContent=x.message}};
 },

 /* Panel: CRUD real contra la API según el rol */
 async panel(){
    if(u.rol==='Cliente'){
         const pt=document.querySelector('.page-title');if(pt)pt.textContent='MIS RESEÑAS';
   const EMP=await api('empresas'),empOpts=EMP.map(e=>[e.id,e.nombre]);
   const estrellas=[5,4,3,2,1].map(n=>[n,'★'.repeat(n)+'☆'.repeat(5-n)+` (${n})`]);
   const mias={title:'Mis reseñas',
    load:async()=>(await api('calificaciones')).filter(r=>r.autorId===u.id).map(r=>({...r,id_empresa:r.empresaId,puntuacion:r.rating,comentario:r.texto})),
    cols:[{label:'Empresa',fmt:r=>esc(r.empresa)},{label:'Calificación',fmt:r=>stars(r.rating)},{label:'Comentario',fmt:r=>esc(r.texto)},{k:'fecha',label:'Fecha'}],
    fields:[{k:'id_empresa',label:'Empresa (al editar no se cambia)',options:empOpts,num:1},{k:'puntuacion',label:'Calificación',options:estrellas,num:1},{k:'comentario',label:'Comentario (mínimo 10 caracteres)'}],
    add:true,edit:true,del:true,
    save:(v,id)=>api('calificaciones',{method:id?'PUT':'POST',query:id?{id}:{},body:v}),
    remove:id=>api('calificaciones',{method:'DELETE',query:{id}})};
   $('#tabs').innerHTML='';crud($('#tab'),mias);return}
  const A=u.rol==='Administrador',own=u.rol==='Empresa';
  const opt=a=>a.map(x=>[x,x]),YN=[[1,'Sí'],[0,'No']];
  if(own&&!u.empresa_id){$('#tab').innerHTML='<p class="no-results">Tu usuario no tiene una empresa asignada. Pídele al administrador que la cree.</p>';return}
  const EMPS=A?await api('empresas',{query:{todas:1}}):[];
  const empOpts=EMPS.map(e=>[e.id,e.nombre]);
  const owners=A?(await api('usuarios',{query:{rol:'Empresa'}})).map(x=>[x.id,`${x.nombre} (${x.correo})`]):[];

  const uni={title:own?'Mis prendas':'Prendas',load:()=>api('productos',{query:{todos:1}}),
   cols:[{k:'prenda',label:'Prenda'},{k:'programa',label:'Programa'},{label:'Empresa',fmt:r=>esc(r.empresa)},{label:'Precio',fmt:r=>money(r.precio)},{k:'tela',label:'Tela'},{k:'calidad',label:'Calidad'},{label:'Disponible',fmt:r=>r.disponible?'Sí':'No'}],
   fields:[...(own?[]:[{k:'empresaId',label:'Empresa',options:empOpts,num:1}]),{k:'prenda',label:'Prenda',options:opt(PRENDAS)},{k:'programa',label:'Programa',options:opt(PROGS)},{k:'precio',label:'Precio (COP)',type:'number',num:1},{k:'tela',label:'Tela'},{k:'calidad',label:'Calidad',options:opt(CALIDADES)},{k:'talla',label:'Talla',opt:1},{k:'disponible',label:'Disponible',options:YN,num:1}],
   add:true,edit:true,del:true,
   save:(v,id)=>api('productos',{method:id?'PUT':'POST',query:id?{id}:{},body:v}),
   remove:id=>api('productos',{method:'DELETE',query:{id}}),delLabel:'Descontinuar',delMsg:'¿Descontinuar esta prenda? Dejará de verse en la página, pero se conserva en la base de datos.',delOk:'Prenda descontinuada.'};

     const desc={title:'Prendas descontinuadas',load:()=>api('productos',{query:{descontinuados:1}}),
   cols:[{label:'Empresa',fmt:r=>esc(r.empresa)},{k:'prenda',label:'Prenda'},{k:'programa',label:'Programa'},{label:'Precio',fmt:r=>money(r.precio)},{k:'fecha',label:'Fecha'},{k:'por',label:'Por'}],
   fields:[],extra:[{id:'restaurar',label:'Restaurar',ok:'Prenda restaurada.',run:id=>api('productos',{method:'POST',query:{accion:'restaurar',id}})}]};

    const empBase=[{k:'nombre',label:'Nombre'},{k:'slogan',label:'Eslogan',opt:1},{k:'ubicacion',label:'Ubicación'},{k:'whatsapp',label:'WhatsApp (10 dígitos)'},{k:'telefono',label:'Teléfono'},{k:'correo',label:'Correo',type:'email',opt:1},{k:'entrega',label:'Días de entrega',type:'number'},{k:'descripcion',label:'Descripción',opt:1},{k:'horario',label:'Horario de atención',opt:1},{k:'metodo_pago',label:'Métodos de pago (ej: Efectivo, Nequi, transferencia)',opt:1},{k:'foto_local',label:'Foto del local (archivo en public/img/empresas, ej: mi-local.jpg)',opt:1},{k:'maps_url',label:'Enlace de Google Maps (opcional, el corto de Compartir)',opt:1}];
  const empCols=[{k:'nombre',label:'Nombre'},{k:'ubicacion',label:'Ubicación'},{k:'whatsapp',label:'WhatsApp'},{k:'telefono',label:'Teléfono'},{k:'entrega',label:'Entrega (días)'}];
  const tabs=[];
  if(own){
   tabs.push(['Datos de mi empresa',{title:'Datos de mi empresa',load:async()=>[await api('empresas',{query:{id:u.empresa_id}})],cols:empCols,fields:empBase,edit:true,
    save:(v,id)=>api('empresas',{method:'PUT',query:{id},body:v})}]);
   tabs.push(['Mis prendas',uni]);
      tabs.push(['Descontinuadas',desc]);
  }else{
   tabs.push(['Usuarios',{title:'Usuarios',load:()=>api('usuarios'),
    cols:[{k:'nombre',label:'Nombre'},{k:'correo',label:'Correo'},{k:'rol',label:'Rol'},{label:'Empresa',fmt:r=>r.empresa?esc(r.empresa):'—'},{label:'Activo',fmt:r=>r.estado?'Sí':'No'}],
    fields:[{k:'nombre',label:'Nombre'},{k:'correo',label:'Correo',type:'email'},{k:'telefono',label:'Teléfono',opt:1},{k:'rol',label:'Rol',options:opt(['Cliente','Empresa','Administrador'])},{k:'estado',label:'Activo',options:YN,num:1},{k:'contrasena',label:'Contraseña (al editar, vacío = no cambiar)',type:'password',onlyNew:1}],
    add:true,edit:true,del:r=>r.id!==u.id,
    save:(v,id)=>api('usuarios',{method:id?'PUT':'POST',query:id?{id}:{},body:v}),
    remove:id=>api('usuarios',{method:'DELETE',query:{id}}),delLabel:'Desactivar',delMsg:'¿Desactivar este usuario? No podrá iniciar sesión, pero se conserva en la base de datos.',delOk:'Usuario desactivado.'}]);
   tabs.push(['Empresas',{title:'Empresas',load:()=>api('empresas',{query:{todas:1}}),cols:[...empCols,{label:'Activa',fmt:r=>r.estado?'Sí':'No'}],
    fields:[...empBase.slice(0,1),{k:'nit',label:'NIT (opcional)',opt:1},{k:'id_usuario',label:'Usuario dueño (rol Empresa)',options:owners,num:1},...empBase.slice(1),{k:'estado',label:'Activa',options:YN,num:1}],
    add:true,edit:true,del:true,
    save:(v,id)=>api('empresas',{method:id?'PUT':'POST',query:id?{id}:{},body:v}),
    remove:id=>api('empresas',{method:'DELETE',query:{id}}),delLabel:'Desactivar',delMsg:'¿Desactivar esta empresa? Dejará de verse en la página, pero se conserva en la base de datos.',delOk:'Empresa desactivada.'}]);
   tabs.push(['Prendas',uni]);
      tabs.push(['Descontinuadas',desc]);
   tabs.push(['Mensajes',msgCfg]);
  }
  $('#tabs').innerHTML=tabs.map((t,i)=>`<button class="btn btn-sm btn-light" data-i="${i}" type="button">${t[0]}</button>`).join('');
  const show=i=>{document.querySelectorAll('#tabs [data-i]').forEach(b=>b.classList.toggle('on',+b.dataset.i===i));crud($('#tab'),tabs[i][1])};
  $('#tabs').onclick=e=>{const b=e.target.closest('[data-i]');if(b)show(+b.dataset.i)};
  show(0);
 }
};
Promise.resolve(PG[page]?.()).catch(e=>{console.error(e);const c=$('.container');if(c)c.insertAdjacentHTML('afterbegin',`<p class="no-results">${esc(e.message)}</p>`)});
})();