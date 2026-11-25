<?php
// POST (público) envía un mensaje  |  GET y DELETE ?id= solo Administrador
require_once __DIR__ . '/../../Config/helpers.php';

try {
    switch (metodo()) {
        case 'POST':
            $d = entrada();
            $n = limpiar($d['nombre'] ?? '', 100);
            $c = strtolower(limpiar($d['correo'] ?? '', 100));
            $m = limpiar($d['mensaje'] ?? '', 1000);
            if (mb_strlen($n) < 3 || !filter_var($c, FILTER_VALIDATE_EMAIL) || mb_strlen($m) < 10) {
                fallar('Revisa: nombre, correo válido y mensaje de mínimo 10 caracteres.', 422);
            }
            $pdo->prepare('INSERT INTO mensaje_contacto (nombre, correo, mensaje) VALUES (?, ?, ?)')->execute([$n, $c, $m]);
            responder(['mensaje' => '¡Gracias! Recibimos tu mensaje.'], 201);

        case 'GET':
            exigir_api(['Administrador']);
            $r = $pdo->query("SELECT id_mensaje AS id, nombre, correo, mensaje, DATE_FORMAT(fecha, '%d/%m/%Y %H:%i') AS fecha FROM mensaje_contacto ORDER BY id_mensaje DESC")->fetchAll();
            responder($r);

        case 'DELETE':
            exigir_api(['Administrador']);
            $pdo->prepare('DELETE FROM mensaje_contacto WHERE id_mensaje = ?')->execute([(int)($_GET['id'] ?? 0)]);
            responder(['mensaje' => 'Mensaje eliminado']);

        default:
            fallar('Método no permitido.', 405);
    }
} catch (PDOException $e) {
    error_sql($e);
}
