<?php $pagina = 'index'; $titulo = 'Catálogo'; require __DIR__ . '/partials/head.php'; ?>
<main class="page"><div class="container">
<section class="hero"><div class="hero-grid"><div class="hero-content"><div class="tagline">COMPARA, ELIGE, VISTE TU FUTURO</div><h1>UNIFORMES DEL SENA EN UN SOLO LUGAR</h1><p>Compara empresas que venden uniformes del SENA: precios, telas, calidad, tiempos de entrega, ubicaciones y calificaciones.</p></div><div class="hero-media"><img src="<?= BASE ?>/public/img/inicio-uniformate.png" alt="Aprendices SENA"></div></div></section>
<div class="welcome" id="welcome"></div>
<div class="filters"><input type="search" id="q" placeholder="Buscar: botas, overol, bata, empresa, tela..." aria-label="Buscar uniformes"><select id="prog" aria-label="Filtrar por programa"><option value="">Todos los programas</option><option>ADSO</option><option>Salud</option><option>Mantenimiento</option><option>General</option></select></div>
<div class="welcome" id="cmp-bar" hidden></div>
<div class="company-grid" id="lista"></div>
</div></main>
<?php require __DIR__ . '/partials/foot.php'; ?>
