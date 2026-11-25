<?php
// CRUD de usuarios - solo Administrador. GET ?rol=Empresa filtra por rol.
require_once __DIR__ . '/../../Config/helpers.php';
require_once __DIR__ . '/../../models/Usuario.php';

$admin = exigir_api(['Administrador']);
$m = new Usuario($pdo);
$id = (int)($_GET['id'] ?? 0);
const ROLES = ['Cliente', 'Empresa', 'Administrador'];

function datos_usuario(array $in, bool $crear): array
{
    $d = [];
    if (array_key_exists('nombre', $in)) {
        $d['nombre'] = limpiar($in['nombre'], 100);
        if (mb_strlen($d['nombre']) < 3) {
            fallar('El nombre debe tener mínimo 3 letras.', 422);
        }
    }
    if (array_key_exists('correo', $in)) {
        $d['correo'] = strtolower(limpiar($in['correo'], 100));
        if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
            fallar('Correo no válido.', 422);
        }
    }
    if (array_key_exists('telefono', $in)) {
        $d['telefono'] = limpiar($in['telefono'], 20) ?: null;
    }
    if (array_key_exists('rol', $in)) {
        if (!in_array($in['rol'], ROLES, true)) {
            fallar('Rol no válido.', 422);
        }
        $d['rol'] = $in['rol'];
    }
    if (array_key_exists('estado', $in)) {
        $d['estado'] = (int)(bool)$in['estado'];
    }
    if (!empty($in['contrasena'])) {
        if (strlen($in['contrasena']) < 8 || !preg_match('/[A-Za-z]/', $in['contrasena']) || !preg_match('/\d/', $in['contrasena'])) {
            fallar('La contraseña debe tener mínimo 8 caracteres, con letras y números.', 422);
        }
        $d['contrasena'] = $in['contrasena'];
    }
    if ($crear) {
        foreach (['nombre', 'correo', 'contrasena', 'rol'] as $req) {
            if (empty($d[$req])) {
                fallar("Falta el campo obligatorio: $req.", 422);
            }
        }
    }
    return $d;
}

try {
    switch (metodo()) {
        case 'GET':
            if ($id) {
                $u = $m->porId($id) ?? fallar('Usuario no encontrado.', 404);
                unset($u['contrasena']);
                responder($u);
            }
            $rol = $_GET['rol'] ?? null;
            responder($m->listar(in_array($rol, ROLES, true) ? $rol : null));

        case 'POST':
            $nuevo = $m->crear(datos_usuario(entrada(), true));
            registrar_actividad($pdo, $admin['id'], 'USUARIO_CREAR', "Usuario #$nuevo");
            $u = $m->porId($nuevo);
            unset($u['contrasena']);
            responder($u, 201);

        case 'PUT':
            $id || fallar('Falta el id del usuario (?id=).', 422);
            $m->porId($id) ?? fallar('Usuario no encontrado.', 404);
            $d = datos_usuario(entrada(), false);
            if ($id === $admin['id'] && ((isset($d['rol']) && $d['rol'] !== 'Administrador') || (isset($d['estado']) && !$d['estado']))) {
                fallar('No puedes quitarte el rol de administrador ni desactivarte a ti mismo.', 422);
            }
            $m->actualizar($id, $d);
            registrar_actividad($pdo, $admin['id'], 'USUARIO_EDITAR', "Usuario #$id");
            $u = $m->porId($id);
            unset($u['contrasena']);
            responder($u);

        case 'DELETE':
            $id || fallar('Falta el id del usuario (?id=).', 422);
            if ($id === $admin['id']) {
                fallar('No puedes eliminar tu propio usuario.', 422);
            }
            $m->porId($id) ?? fallar('Usuario no encontrado.', 404);
            if ($m->idEmpresa($id)) {
                fallar('Este usuario es dueño de una empresa. Elimina o reasigna la empresa primero.', 409);
            }
            $m->eliminar($id);
            registrar_actividad($pdo, $admin['id'], 'USUARIO_ELIMINAR', "Usuario #$id");
            responder(['mensaje' => 'Usuario eliminado']);

        default:
            fallar('Método no permitido.', 405);
    }
} catch (PDOException $e) {
    error_sql($e);
}
