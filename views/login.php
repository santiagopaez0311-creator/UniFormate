<?php 
$pagina = 'login'; $titulo = 'Ingresar'; require __DIR__ . '/partials/head.php'; ?>
<button id="theme" class="icon-btn" type="button" aria-label="Cambiar tema claro u oscuro" style="position:fixed;top:12px;right:12px;color:#fff;z-index:5"><i class="fa-solid fa-moon"></i></button>
<div class="login-wrap"><div class="bg-anim" aria-hidden="true"><i class="fa-solid fa-shirt" style="--x:5%;--s:38px;--d:16s;--l:-0s"></i><i class="fa-solid fa-scissors" style="--x:18%;--s:26px;--d:13s;--l:-3s"></i><i class="fa-solid fa-tags" style="--x:30%;--s:34px;--d:18s;--l:-6s"></i><i class="fa-solid fa-star" style="--x:42%;--s:22px;--d:12s;--l:-1s"></i><i class="fa-solid fa-shield-halved" style="--x:55%;--s:40px;--d:17s;--l:-4s"></i><i class="fa-solid fa-layer-group" style="--x:67%;--s:28px;--d:14s;--l:-7s"></i><i class="fa-solid fa-shirt" style="--x:78%;--s:24px;--d:12s;--l:-2s"></i><i class="fa-solid fa-user-graduate" style="--x:90%;--s:36px;--d:15s;--l:-5s"></i></div><div class="login-box">
<div class="logo-icon login-logo"><img src="<?= BASE ?>/public/img/logo-uniformate-web.png" alt="Logo UniFormate"></div>
<h1>UniFormate</h1>

<div class="form-group"><label for="rol-select">Ingresar como</label>
<select id="rol-select">
 <option value="Cliente">Aprendiz / Usuario</option>
 <option value="Empresa">Empresa</option>
 <option value="Administrador">Administrador</option>
 <option value="Visitante">Visitante (solo ver el catálogo)</option>
</select></div>

<div class="tabs auth-tabs"><button class="btn btn-sm btn-light" type="button" data-tab="login">Ingresar</button><button class="btn btn-sm btn-light" type="button" data-tab="reg">Crear cuenta</button></div>
<p class="error-message" id="l-err" role="alert"></p>

<form id="login-form" novalidate>
<div class="form-group"><label for="l-mail">Correo</label><input id="l-mail" type="email" autocomplete="username" placeholder="usuario@correo.com"></div>
<div class="form-group"><label for="l-pass">Contraseña</label><input id="l-pass" type="password" autocomplete="current-password"></div>
<button class="btn btn-primary btn-block">Ingresar</button></form>

<form id="reg-form" novalidate hidden>
<div class="form-group"><label for="r-nombre">Nombre completo</label><input id="r-nombre" autocomplete="name" maxlength="100"></div>
<div class="form-group"><label for="r-mail">Correo</label><input id="r-mail" type="email" autocomplete="email" placeholder="usuario@misena.edu.co" maxlength="100"></div>
<div class="form-group"><label for="r-tel">Teléfono (opcional)</label><input id="r-tel" type="tel" autocomplete="tel" maxlength="20"></div>
<div class="form-group"><label for="r-pass">Contraseña (mín. 8, letras y números)</label><input id="r-pass" type="password" autocomplete="new-password" maxlength="72"></div>
<button class="btn btn-primary btn-block">Crear cuenta de aprendiz</button></form>

<form id="emp-form" novalidate hidden>
<div class="form-group"><label for="e-empresa">Nombre de la empresa</label><input id="e-empresa" maxlength="100"></div>
<div class="form-group"><label for="e-nit">NIT</label><input id="e-nit" maxlength="30" placeholder="900111222-3"></div>
<div class="form-group"><label for="e-ubic">Ubicación</label><input id="e-ubic" maxlength="150" placeholder="Bogotá - Chapinero"></div>
<div class="form-group"><label for="e-wa">WhatsApp (10 dígitos)</label><input id="e-wa" type="tel" maxlength="10" inputmode="numeric"></div>
<div class="form-group"><label for="e-nombre">Nombre del responsable</label><input id="e-nombre" autocomplete="name" maxlength="100"></div>
<div class="form-group"><label for="e-mail">Correo</label><input id="e-mail" type="email" autocomplete="email" maxlength="100"></div>
<div class="form-group"><label for="e-pass">Contraseña (mín. 8, letras y números)</label><input id="e-pass" type="password" autocomplete="new-password" maxlength="72"></div>
<button class="btn btn-primary btn-block">Enviar solicitud de empresa</button></form>

<p style="margin-top:14px"><a href="<?= BASE ?>/views/index.php">← Seguir como visitante</a></p>
</div></div>
<?php require __DIR__ . '/partials/foot.php'; ?>