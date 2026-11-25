<?php $pagina = 'contacto'; $titulo = 'Contáctanos'; require __DIR__ . '/partials/head.php'; ?>
<main class="page"><div class="container">
<div class="subheading">CONTÁCTANOS</div><h1 class="page-title">¿TIENES ALGUNA DUDA?</h1><p>Déjanos tu mensaje y nos pondremos en contacto contigo.</p>
<div id="contact-feedback" class="form-feedback" role="alert"></div>
<form id="contact-form" novalidate><div class="form-group"><label for="nombre">Nombre</label><input id="nombre" name="nombre"></div><div class="form-group"><label for="email">Correo electrónico</label><input id="email" name="email" type="email"></div><div class="form-group"><label for="mensaje">Mensaje</label><textarea id="mensaje" name="mensaje" rows="4"></textarea></div><button class="btn btn-primary">Enviar mensaje <i class="fa-solid fa-paper-plane"></i></button></form>
<div id="msgs"></div>
</div></main>
<?php require __DIR__ . '/partials/foot.php'; ?>
