<?php $pagina = 'reportes'; $titulo = 'Reportes'; $roles = ['Administrador']; require __DIR__ . '/partials/head.php'; ?>
<link rel="stylesheet" href="<?= BASE ?>/css/reportes.css?v=<?= @filemtime(__DIR__ . '/../css/reportes.css') ?>">
<main class="page"><div class="container">
<div class="subheading no-print">ADMINISTRACIÓN</div>
<h1 class="page-title no-print">REPORTES</h1>

<form id="rep-form" class="rep-filtros no-print" novalidate>
  <div class="form-group"><label for="rep-tipo">Reporte</label>
    <select id="rep-tipo">
      <option value="comparadas">Empresas comparadas en el período</option>
      <option value="precios">Precios por prenda</option>
      <option value="empresas">Ranking de empresas</option>
      <option value="consultas">Comparaciones por día</option>
    </select></div>
  <div class="form-group" data-f="precios"><label for="rep-prenda">Prenda</label><select id="rep-prenda"><option value="">Todas</option></select></div>
  <div class="form-group" data-f="precios"><label for="rep-programa">Programa</label><select id="rep-programa"><option value="">Todos</option></select></div>
  <div class="form-group" data-f="comparadas empresas consultas"><label for="rep-desde">Desde</label><input type="date" id="rep-desde"></div>
  <div class="form-group" data-f="comparadas empresas consultas"><label for="rep-hasta">Hasta</label><input type="date" id="rep-hasta"></div>
  <div class="rep-acciones">
    <button class="btn btn-primary" type="submit"><i class="fa-solid fa-chart-column"></i> Generar reporte</button>
    <button class="btn btn-light" type="button" id="rep-csv" disabled><i class="fa-solid fa-file-csv"></i> Exportar CSV</button>
    <button class="btn btn-light" type="button" id="rep-pdf" disabled><i class="fa-solid fa-file-pdf"></i> Imprimir / PDF</button>
  </div>
</form>
<p class="error-message no-print" id="rep-err" role="alert"></p>

<section id="rep-doc" class="rep-doc" hidden>
  <div class="rep-cabecera">
    <img src="<?= BASE ?>/public/img/logo-uniformate-web.png" alt="Logo UniFormate">
    <div><h2 id="rep-titulo"></h2><p id="rep-meta"></p><p id="rep-filtros-txt"></p></div>
  </div>
  <div class="table-wrapper"><table id="rep-tabla"></table></div>
  <p class="rep-pie" id="rep-pie"></p>
</section>
</div></main>
<script src="<?= BASE ?>/js/reportes.js"></script>
<?php require __DIR__ . '/partials/foot.php'; ?>