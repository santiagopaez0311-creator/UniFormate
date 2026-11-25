<?php
// Ejecutar UNA vez después de importar la BD: convierte las contraseñas de prueba a hash seguro.
require_once __DIR__ . '/conexion.php';
header('Content-Type: text/plain; charset=utf-8');

$n = 0;
foreach ($pdo->query('SELECT id_usuario, contrasena FROM usuario')->fetchAll() as $r) {
    if (!str_starts_with($r['contrasena'], '$2y$') && !str_starts_with($r['contrasena'], '$argon')) {
        $pdo->prepare('UPDATE usuario SET contrasena = ? WHERE id_usuario = ?')
            ->execute([password_hash($r['contrasena'], PASSWORD_DEFAULT), $r['id_usuario']]);
        $n++;
    }
}
echo "Listo: $n contraseña(s) protegidas con password_hash().\n";
echo "Ya puedes entrar en http://localhost/UniFormate/ con la contraseña de prueba.\n";
