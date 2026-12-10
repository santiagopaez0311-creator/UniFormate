<?php
// GET ?empresa=ID  |  POST {id_empresa, puntuacion, comentario} (Cliente)
// PUT ?id= {puntuacion, comentario} (Cliente, solo la suya)  |  DELETE ?id=
require_once __DIR__ . '/../../Config/helpers.php';

$SEL = "SELECT c.id_calificacion AS id, c.id_usuario AS autorId, u.nombre, c.id_empresa AS empresaId, e.nombre_empresa AS empresa,
        c.puntuacion AS rating, c.comentario AS texto, DATE_FORMAT(c.fecha, '%d/%m/%Y') AS fecha
        FROM calificacion c INNER JOIN usuario u ON u.id_usuario = c.id_usuario INNER JOIN empresa e ON e.id_empresa = c.id_empresa";

try {
    switch (metodo()) {
        case 'GET':
            $emp = (int)($_GET['empresa'] ?? 0);
                        $s = $pdo->prepare($SEL . ' WHERE c.eliminada = 0' . ($emp ? ' AND c.id_empresa = ?' : '') . ' ORDER BY c.fecha DESC, c.id_calificacion DESC');
            $s->execute($emp ? [$emp] : []);
            responder(array_map(function ($r) {
                $r['id'] = (int)$r['id'];
                $r['autorId'] = (int)$r['autorId'];
                $r['empresaId'] = (int)$r['empresaId'];
                $r['rating'] = (int)$r['rating'];
                return $r;
            }, $s->fetchAll()));

        case 'POST':
            $u = exigir_api(['Cliente']);
            $d = entrada();
            $idEmp = (int)($d['id_empresa'] ?? 0);
            $punt = (int)($d['puntuacion'] ?? 0);
            $com = limpiar($d['comentario'] ?? '', 500);
            if ($punt < 1 || $punt > 5) {
                fallar('Elige una calificación de 1 a 5 estrellas.', 422);
            }
            if (mb_strlen($com) < 10) {
                fallar('El comentario debe tener al menos 10 caracteres.', 422);
            }
            $ok = $pdo->prepare('SELECT 1 FROM empresa WHERE id_empresa = ? AND estado = 1');
            $ok->execute([$idEmp]);
            if (!$ok->fetchColumn()) {
                fallar('La empresa no existe.', 404);
            }
                        $previa = $pdo->prepare('SELECT id_calificacion, eliminada FROM calificacion WHERE id_usuario = ? AND id_empresa = ?');
            $previa->execute([$u['id'], $idEmp]);
            $ya = $previa->fetch();
            if ($ya && !(int)$ya['eliminada']) {
                fallar('Ya calificaste esta empresa. Edita tu reseña en lugar de crear otra.', 409);
            }
            try {
                if ($ya) { // estaba oculta: se reactiva con el contenido nuevo (la clave única no permite otra fila)
                    $pdo->prepare('UPDATE calificacion SET puntuacion = ?, comentario = ?, fecha = NOW(), eliminada = 0 WHERE id_calificacion = ?')
                        ->execute([$punt, $com, $ya['id_calificacion']]);
                } else {
                    $pdo->prepare('INSERT INTO calificacion (id_usuario, id_empresa, puntuacion, comentario) VALUES (?, ?, ?, ?)')
                        ->execute([$u['id'], $idEmp, $punt, $com]);
                }
            } catch (PDOException $e) {
                if (str_contains($e->getMessage(), '1062')) {
                    fallar('Ya calificaste esta empresa. Edita tu reseña en lugar de crear otra.', 409);
                }
                throw $e;
            }
            registrar_actividad($pdo, $u['id'], 'RESENA_CREAR', "Empresa #$idEmp: $punt estrellas");
            responder(['mensaje' => 'Reseña guardada'], 201);

        case 'PUT':
            $u = exigir_api(['Cliente']);
            $id = (int)($_GET['id'] ?? 0);
            $d = entrada();
            $punt = (int)($d['puntuacion'] ?? 0);
            $com = limpiar($d['comentario'] ?? '', 500);
            if ($punt < 1 || $punt > 5) {
                fallar('Elige una calificación de 1 a 5 estrellas.', 422);
            }
            if (mb_strlen($com) < 10) {
                fallar('El comentario debe tener al menos 10 caracteres.', 422);
            }
            $s = $pdo->prepare('SELECT id_usuario FROM calificacion WHERE id_calificacion = ? AND eliminada = 0');
            $s->execute([$id]);
            $autor = $s->fetchColumn();
            if ($autor === false) {
                fallar('Reseña no encontrada.', 404);
            }
            if ((int)$autor !== (int)$u['id']) {
                fallar('Solo puedes editar tus propias reseñas.', 403);
            }
            $pdo->prepare('UPDATE calificacion SET puntuacion = ?, comentario = ? WHERE id_calificacion = ?')->execute([$punt, $com, $id]);
            registrar_actividad($pdo, $u['id'], 'RESENA_EDITAR', "Reseña #$id");
            responder(['mensaje' => 'Reseña actualizada']);

        case 'DELETE':
            $u = exigir_api(['Cliente', 'Administrador']);
            $id = (int)($_GET['id'] ?? 0);
            $s = $pdo->prepare('SELECT id_usuario FROM calificacion WHERE id_calificacion = ? AND eliminada = 0');
            $s->execute([$id]);
            $autor = $s->fetchColumn();
            if ($autor === false) {
                fallar('Reseña no encontrada.', 404);
            }
            if ($u['rol'] !== 'Administrador' && (int)$autor !== (int)$u['id']) {
                fallar('Solo puedes eliminar tus propias reseñas.', 403);
            }
            $pdo->prepare('UPDATE calificacion SET eliminada = 1 WHERE id_calificacion = ?')->execute([$id]);
            registrar_actividad($pdo, $u['id'], 'RESENA_ELIMINAR', "Reseña #$id");
            responder(['mensaje' => 'Reseña eliminada']);

        default:
            fallar('Método no permitido.', 405);
    }
} catch (PDOException $e) {
    error_sql($e);
}