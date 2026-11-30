<?php
require_once __DIR__ . '/../models/Empresa.php';
require_once __DIR__ . '/../models/Usuario.php';

class EmpresaController
{
    public static function manejar(PDO $pdo): void
    {
        $m = new Empresa($pdo);
        $id = (int)($_GET['id'] ?? 0);

        try {
            switch (metodo()) {
                case 'GET':
                    if ($id) {
                        $e = $m->obtener($id) ?? fallar('Empresa no encontrada.', 404);
                        responder($e);
                    }
                    $u = usuario_actual();
                    $todas = !empty($_GET['todas']) && $u && $u['rol'] === 'Administrador';
                    responder($m->listar(!$todas));

                case 'POST':
                    $u = exigir_api(['Administrador']);
                    $d = self::datos(entrada(), true, true);
                    $nuevo = $m->crear($d);
                    registrar_actividad($pdo, $u['id'], 'EMPRESA_CREAR', 'Empresa #' . $nuevo);
                    responder($m->obtener($nuevo), 201);

                case 'PUT':
                    $u = exigir_api(['Administrador', 'Empresa']);
                    $id || fallar('Falta el id de la empresa (?id=).', 422);
                    $admin = $u['rol'] === 'Administrador';
                    if (!$admin && (int)$u['empresa_id'] !== $id) {
                        fallar('Solo puedes editar tu propia empresa.', 403);
                    }
                    $m->obtener($id) ?? fallar('Empresa no encontrada.', 404);
                                        $d = self::datos(entrada(), $admin, false);
                    $m->actualizar($id, $d);
                    if ($admin && array_key_exists('estado', $d)) { // aprobar o desactivar la empresa también activa o desactiva a su dueño
                        $pdo->prepare("UPDATE usuario SET estado = ? WHERE rol = 'Empresa' AND id_usuario = (SELECT id_usuario FROM empresa WHERE id_empresa = ?)")->execute([$d['estado'], $id]);
                    }
                    registrar_actividad($pdo, $u['id'], 'EMPRESA_EDITAR', 'Empresa #' . $id);
                    responder($m->obtener($id));

                case 'DELETE':
                    $u = exigir_api(['Administrador']);
                    $id || fallar('Falta el id de la empresa (?id=).', 422);
                    $m->obtener($id) ?? fallar('Empresa no encontrada.', 404);
                    $m->eliminar($id);
                    registrar_actividad($pdo, $u['id'], 'EMPRESA_ELIMINAR', 'Empresa #' . $id);
                    responder(['mensaje' => 'Empresa eliminada']);

                default:
                    fallar('Método no permitido.', 405);
            }
        } catch (PDOException $e) {
            error_sql($e);
        }
    }

    // Valida y limpia lo recibido. $admin = puede tocar nit/estado/dueño. $crear = campos obligatorios.
    private static function datos(array $in, bool $admin, bool $crear): array
    {
        $d = [];
        foreach (['nombre' => 100, 'slogan' => 150, 'ubicacion' => 150, 'whatsapp' => 15, 'telefono' => 30, 'correo' => 100, 'descripcion' => 500] as $k => $max) {
            if (array_key_exists($k, $in)) {
                $d[$k] = limpiar($in[$k], $max) ?: null;
            }
        }
        if (array_key_exists('entrega', $in)) {
            if (!is_numeric($in['entrega']) || $in['entrega'] < 0 || $in['entrega'] > 90) {
                fallar('Los días de entrega deben ser un número entre 0 y 90.', 422);
            }
            $d['entrega'] = (int)$in['entrega'];
        }
        if ($admin) {
            if (array_key_exists('nit', $in)) {
                $d['nit'] = limpiar($in['nit'], 30);
            }
            if (array_key_exists('estado', $in)) {
                $d['estado'] = (int)(bool)$in['estado'];
            }
            if (array_key_exists('id_usuario', $in)) {
                $dueno = (new Usuario($GLOBALS['pdo']))->porId((int)$in['id_usuario']);
                if (!$dueno || $dueno['rol'] !== 'Empresa') {
                    fallar('El dueño debe ser un usuario con rol Empresa.', 422);
                }
                $d['id_usuario'] = (int)$dueno['id_usuario'];
            }
        }
        if (isset($d['nombre']) && mb_strlen($d['nombre']) < 3) {
            fallar('El nombre de la empresa debe tener mínimo 3 letras.', 422);
        }
        if (!empty($d['correo']) && !filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
            fallar('El correo de la empresa no es válido.', 422);
        }
        if (!empty($d['whatsapp']) && !preg_match('/^\d{10}$/', $d['whatsapp'])) {
            fallar('El WhatsApp debe tener 10 dígitos.', 422);
        }
        if ($crear) {
            foreach (['nombre', 'nit', 'id_usuario'] as $req) {
                if (empty($d[$req])) {
                    fallar("Falta el campo obligatorio: $req.", 422);
                }
            }
        }
        return $d;
    }
}
