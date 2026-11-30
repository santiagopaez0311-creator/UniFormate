(()=>{
'use strict';
/* UniFormate · pantalla de acceso (js/login.js)
   Ingresar, crear cuenta (aprendiz), registrar empresa y solicitar cuenta de administrador.
   Los avisos salen debajo de cada campo; el servidor repite las mismas reglas. */
const $=(s,r=document)=>r.querySelector(s);
const BASE=(window.UF||{base:''}).base;
const VIEW=p=>`${BASE}/views/${p}.php`;
const authApi=async(query,body)=>{
 const r=await fetch(`${BASE}/controllers/api/auth.php?${new URLSearchParams(query)}`,{method:body?'POST':'GET',credentials:'same-origin',headers:body?{'Content-Type':'application/json'}:{},body:body?JSON.stringify(body):undefined});
 let j={};try{j=await r.json()}catch{}
 if(!r.ok||j.ok===false)throw new Error(j.error||`Error del servidor (${r.status})`);
 return j.data;
};

const err=$('#l-err'),tabs=document.querySelectorAll('[data-tab]');
const rolSel=$('#rol-select'),loginForm=$('#login-form'),regForm=$('#reg-form'),empForm=$('#emp-form'),regBtn=$('#reg-btn');
if(!loginForm||!regForm){console.error('login.js: faltan los formularios en views/login.php');return}
const rolActual=()=>rolSel?rolSel.value:'Cliente';

/* ----- Pestañas Ingresar / Crear cuenta ----- */
const show=t=>{const emp=rolActual()==='Empresa'&&!!empForm;
 loginForm.hidden=t!=='login';
 regForm.hidden=!(t==='reg'&&!emp);
 if(empForm)empForm.hidden=!(t==='reg'&&emp);
 tabs.forEach(b=>b.classList.toggle('on',b.dataset.tab===t));err.textContent=''};
tabs.forEach(b=>b.onclick=()=>show(b.dataset.tab));

/* ----- Avisos por campo ----- */
const SOLO_LETRAS=/^\p{L}+(?:[ '-]\p{L}+)*$/u;
const libres={};   // caché de correos ya consultados
const V={
 nombre:(v,fin)=>{const t=v.replace(/\s+/g,' ').trim();
  if(/[^\p{L} '-]/u.test(t))return '⚠ El nombre solo puede contener letras (sin números ni símbolos).';
  if(!fin)return '';
  if(t.length<3)return 'Escribe tu nombre completo (mínimo 3 letras).';
  return SOLO_LETRAS.test(t)?'':'⚠ El nombre solo puede contener letras.'},
 correo:async(v,fin)=>{const t=v.trim().toLowerCase();
  if(!t)return fin?'Escribe tu correo.':'';
  if(t.length>100||!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(t))return fin?'Escribe un correo válido (ej: usuario@misena.edu.co).':'';
  if(!fin)return '';
  if(!(t in libres)){try{libres[t]=(await authApi({accion:'correo_libre',correo:t})).libre}catch{return ''}}
  return libres[t]?'':'Ese correo ya está registrado. Inicia sesión o usa otro correo.'},
 telefono:(v,fin)=>{const t=v.trim();
  if(!t)return '';
  if(!/^[0-9 +\-]*$/.test(t))return 'El teléfono solo puede tener números.';
  return fin&&!/^[0-9 +\-]{7,20}$/.test(t)?'El teléfono debe tener entre 7 y 20 dígitos.':''},
 clave:(v,fin)=>{
  if(!v)return fin?'Escribe una contraseña.':'';
  if(v.length>72)return 'Máximo 72 caracteres.';
  const f=[];if(v.length<8)f.push('mínimo 8 caracteres');if(!/[A-Za-z]/.test(v))f.push('una letra');if(!/\d/.test(v))f.push('un número');
  return f.length?'Falta: '+f.join(', ')+'.':''},
 empresa:(v,fin)=>fin&&v.trim().length<3?'Escribe el nombre de la empresa (mínimo 3 caracteres).':'',
 nit:(v,fin)=>{const t=v.trim();
  if(/[^0-9-]/.test(t))return 'El NIT solo lleva números y un guion (ej: 900111222-3).';
  if(!fin)return '';
  return /^\d{6,12}(-\d)?$/.test(t)?'':'NIT no válido. Ejemplo: 900111222-3'},
 ubic:(v,fin)=>fin&&v.trim().length<3?'Escribe la ubicación de la empresa.':'',
 wa:(v,fin)=>fin&&!/^\d{10}$/.test(v)?'El WhatsApp debe tener 10 dígitos.':''
};
// Crea el aviso bajo el campo: se revisa al salir del campo y, si "vivo", mientras se escribe
const campo=(id,validar,{vivo=false}={})=>{
 const i=$('#'+id);if(!i)return {run:async()=>true,mostrar(){},limpiar(){}};
 let s=i.parentElement.querySelector('.field-error');
 if(!s){s=document.createElement('small');s.className='field-error';s.setAttribute('role','alert');s.hidden=true;i.after(s)}
 const mostrar=m=>{i.classList.toggle('invalid',!!m);i.setAttribute('aria-invalid',m?'true':'false');s.textContent=m||'';s.hidden=!m};
 const run=async(fin=true)=>{const m=await validar(i.value,fin);mostrar(m);return !m};
 i.addEventListener('blur',()=>run(true));
 i.addEventListener('input',()=>{if(vivo||i.classList.contains('invalid'))run(false)});
 return {input:i,run,mostrar,limpiar:()=>mostrar('')};
};
const F={
 reg:[campo('r-nombre',V.nombre,{vivo:true}),campo('r-mail',V.correo),campo('r-tel',V.telefono,{vivo:true}),campo('r-pass',V.clave,{vivo:true})],
 emp:[campo('e-empresa',V.empresa),campo('e-nit',V.nit,{vivo:true}),campo('e-ubic',V.ubic),campo('e-wa',V.wa),campo('e-nombre',V.nombre,{vivo:true}),campo('e-mail',V.correo),campo('e-pass',V.clave,{vivo:true})]
};
const wa=$('#e-wa');if(wa)wa.addEventListener('input',()=>{wa.value=wa.value.replace(/\D/g,'').slice(0,10)});   // solo números

const validarTodo=async lista=>{const r=await Promise.all(lista.map(c=>c.run(true)));const mal=lista.find((c,k)=>!r[k]);if(mal){mal.input.focus();return false}return true};
// Si el servidor rechaza algo, el mensaje se muestra bajo el campo que corresponde
const errorServidor=(msg,campos)=>{const m=msg.toLowerCase();const hit=campos.find(([clave])=>m.includes(clave));
 if(hit){hit[1].mostrar(msg);hit[1].input.focus()}else err.textContent=msg};
const bloquear=(b,on)=>{if(b)b.disabled=on};
/* Aviso bonito (mismo estilo de "Mi perfil") */
document.body.insertAdjacentHTML('beforeend',`<dialog id="aviso-dlg" class="perfil-dlg aviso-dlg"><div class="perfil-lado izq" aria-hidden="true"><i class="fa-solid fa-shirt"></i><i class="fa-solid fa-scissors"></i><i class="fa-solid fa-tags"></i></div><div class="perfil-lado der" aria-hidden="true"><i class="fa-solid fa-star"></i><i class="fa-solid fa-user-graduate"></i><i class="fa-solid fa-shield-halved"></i></div><div class="aviso-box"><div class="aviso-icono" id="aviso-icono"></div><h3 id="aviso-titulo"></h3><p id="aviso-texto"></p><button class="btn btn-primary" type="button" id="aviso-ok"></button></div></dialog>`);
const avisoDlg=$('#aviso-dlg');
$('#aviso-ok').onclick=()=>avisoDlg.close();
avisoDlg.addEventListener('click',e=>{if(e.target===avisoDlg)avisoDlg.close()});
const aviso=({icono,titulo,texto,boton})=>new Promise(res=>{
 $('#aviso-icono').innerHTML=`<i class="fa-solid ${icono}"></i>`;
 $('#aviso-titulo').textContent=titulo;$('#aviso-texto').textContent=texto;$('#aviso-ok').textContent=boton;
 avisoDlg.addEventListener('close',()=>res(),{once:true});
 avisoDlg.showModal()});
const creada=async(msg,correo,pendiente)=>{
 await aviso(pendiente
  ?{icono:'fa-hourglass-half',titulo:'¡Solicitud enviada!',texto:msg,boton:'Entendido'}
  :{icono:'fa-circle-check',titulo:'¡Cuenta creada!',texto:'Ya puedes iniciar sesión con tu correo y tu contraseña.',boton:'Ir a iniciar sesión'});
 Object.keys(libres).forEach(k=>delete libres[k]);show('login');$('#l-mail').value=correo;$('#l-pass').value='';$('#l-pass').focus()};

/* ----- Selector de rol ----- */
const TXT={Cliente:['Crear cuenta','Crear cuenta de aprendiz'],Empresa:['Registrar empresa',''],Administrador:['Solicitar cuenta','Solicitar cuenta de administrador']};
const setRol=r=>{const t=TXT[r]||TXT.Cliente;
 const tab=document.querySelector('[data-tab="reg"]');if(tab)tab.textContent=t[0];
 if(regBtn&&t[1])regBtn.textContent=t[1];
 show('login')};
if(rolSel){rolSel.onchange=e=>setRol(e.target.value);rolSel.value='Cliente'}
setRol('Cliente');

/* ----- Ingresar ----- */
loginForm.onsubmit=async e=>{e.preventDefault();err.textContent='';
 const correo=$('#l-mail').value.trim(),pass=$('#l-pass').value;
 if(!correo||!pass){err.textContent='Escribe tu correo y tu contraseña.';return}
 try{const r=await authApi({accion:'login'},{correo,contrasena:pass,rol:rolActual()});
  location.href=VIEW(r.rol==='Cliente'?'index':'panel')}
 catch(x){err.textContent=x.message}};

/* ----- Crear cuenta de aprendiz / solicitar cuenta de administrador (queda pendiente) ----- */
regForm.onsubmit=async e=>{e.preventDefault();err.textContent='';
 if(!await validarTodo(F.reg))return;
 const admin=rolActual()==='Administrador',correo=$('#r-mail').value.trim().toLowerCase();
 bloquear(regBtn,true);
 try{const r=await authApi({accion:admin?'registro_admin':'registro'},{nombre:$('#r-nombre').value,correo,telefono:$('#r-tel').value,contrasena:$('#r-pass').value});
   regForm.reset();F.reg.forEach(c=>c.limpiar());await creada(r.mensaje,correo,admin)}
 catch(x){errorServidor(x.message,[['correo',F.reg[1]],['nombre',F.reg[0]],['teléfono',F.reg[2]],['contraseña',F.reg[3]]])}
 finally{bloquear(regBtn,false)}};

/* ----- Registrar empresa (queda pendiente hasta que un administrador la apruebe) ----- */
if(empForm)empForm.onsubmit=async e=>{e.preventDefault();err.textContent='';
 if(!await validarTodo(F.emp))return;
 const correo=$('#e-mail').value.trim().toLowerCase(),btn=empForm.querySelector('button');
 bloquear(btn,true);
 try{const r=await authApi({accion:'registro_empresa'},{empresa:$('#e-empresa').value,nit:$('#e-nit').value,ubicacion:$('#e-ubic').value,whatsapp:$('#e-wa').value,nombre:$('#e-nombre').value,correo,contrasena:$('#e-pass').value});
   empForm.reset();F.emp.forEach(c=>c.limpiar());await creada(r.mensaje,correo,true)}
 catch(x){errorServidor(x.message,[['nit',F.emp[1]],['correo',F.emp[5]],['whatsapp',F.emp[3]],['empresa',F.emp[0]],['ubicación',F.emp[2]],['nombre',F.emp[4]],['contraseña',F.emp[6]]])}
 finally{bloquear(btn,false)}};

console.info('login.js cargado');
})();