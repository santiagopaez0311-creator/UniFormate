<?php
// Configuración general + sesión. Se incluye en TODAS las vistas y endpoints.
const BASE = '/UniFormate';   // carpeta del proyecto dentro de htdocs
const DEBUG = true;           // en producción: false

if (session_status() === PHP_SESSION_NONE) {
    session_name('uniformate');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function usuario_actual(): ?array
{
    return $_SESSION['usuario'] ?? null;
}

function h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
