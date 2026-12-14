<?php
// Variables que define cada vista antes de incluir este archivo:
//   $pagina (string)  $titulo (string)  $roles (opcional: roles que pueden entrar; si no se define la página es pública)
require_once __DIR__ . '/../../Config/app.php';
$u = usuario_actual();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!empty($roles)) {
    if (!$u) {
        header('Location: ' . BASE . '/views/login.php');
        exit;
    }
    if (!in_array($u['rol'], $roles, true)) {
        header('Location: ' . BASE . '/views/index.php');
        exit;
    }
}
if ($pagina === 'login' && $u) {
    header('Location: ' . BASE . '/views/index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title><?= h($titulo) ?> - UniFormate</title>
<script>document.documentElement.dataset.theme=localStorage.getItem('uf_theme')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light')</script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE ?>/css/styles.css">
<link rel="stylesheet" href="<?= BASE ?>/css/extras.css">
<link rel="stylesheet" href="<?= BASE ?>/css/ui.css?v=<?= @filemtime(__DIR__ . '/../../css/ui.css') ?>">
<link rel="stylesheet" href="<?= BASE ?>/css/tema.css?v=<?= @filemtime(__DIR__ . '/../../css/tema.css') ?>"></head><body data-page="<?= h($pagina) ?>">
<script>window.UF = <?= json_encode(['base' => BASE, 'user' => $u], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
