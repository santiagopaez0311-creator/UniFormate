<?php
require_once __DIR__ . '/controllers/AuthController.php';
exigirSesion('/UniFormate/login.php');

$usuario = usuarioActual();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel - UniFormate</title>
  <script>
    document.documentElement.dataset.theme = localStorage.getItem('uf_theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    window.UF_USER = <?= json_encode($usuario, JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="css/styles.css">
</head>
<body data-page="panel">
  <main class="page">
    <div class="container">
      <h1 class="page-title">PANEL DE GESTIÓN</h1>
      <div class="tabs" id="tabs"></div>
      <div id="tab"></div>
    </div>
  </main>
  <script src="js/main.js"></script>
</body>
</html>