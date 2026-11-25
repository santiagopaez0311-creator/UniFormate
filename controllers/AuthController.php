<?php
require_once __DIR__ . '/../models/Usuario.php';

class AuthController
{
    public static function manejar(PDO $pdo): void
    {
        $accion = $_GET['accion'] ?? '';
        $m = new Usuario($pdo);

        switch ($accion) {
            case 'yo':
                responder(usuario_actual());
            case 'login':
                self::soloPost();
                self::login($pdo, $m);
            case 'registro':
                self::soloPost();
                self::registro($pdo, $m);
            case 'logout':
                self::soloPost();
                $u = usuario_actual();
                if ($u) {
                    registrar_actividad($pdo, $u['id'], 'LOGOUT', 'Cierre de sesión');
                }
                $_SESSION = [];
                session_destroy();
                responder(['mensaje' => 'Sesión cerrada']);
            default:
                fallar('Acción no válida. Usa ?accion=login|registro|logout|yo', 404);
        }
    }

    private static function soloPost(): void
    {
        if (metodo() !== 'POST') {
            fallar('Método no permitido. Usa POST.', 405);
        }
    }

    private static function iniciarSesion(Usuario $m, array $u): void
    {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id' => (int)$u['id_usuario'],
            'nombre' => $u['nombre'],
            'correo' => $u['correo'],
            'rol' => $u['rol'],
            'empresa_id' => $u['rol'] === 'Empresa' ? $m->idEmpresa((int)$u['id_usuario']) : null,
        ];
    }

    private static function login(PDO $pdo, Usuario $m): never
    {
        $d = entrada();
        $correo = strtolower(limpiar($d['correo'] ?? '', 100));
        $pass = (string)($d['contrasena'] ?? '');
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $pass === '') {
            fallar('Escribe tu correo y tu contraseña.', 422);
        }
        $u = $m->porCorreo($correo);
        if (!$u || !(int)$u['estado'] || !password_verify($pass, $u['contrasena'])) {
            usleep(300000); // frena intentos masivos
            fallar('Correo o contraseña incorrectos.', 401);
        }
                $rolElegido = limpiar($d['rol'] ?? '', 20);
        if ($rolElegido !== '' && $rolElegido !== $u['rol']) {
            fallar('Esta cuenta no pertenece al rol que seleccionaste.', 403);
        }
        if (password_needs_rehash($u['contrasena'], PASSWORD_DEFAULT)) {
            $m->actualizarHash((int)$u['id_usuario'], $pass);
        }
        self::iniciarSesion($m, $u);
        registrar_actividad($pdo, (int)$u['id_usuario'], 'LOGIN', 'Inicio de sesión como ' . $u['rol']);
        responder(usuario_actual());
    }

    private static function registro(PDO $pdo, Usuario $m): never
    {
        $d = entrada();
        $nombre = limpiar($d['nombre'] ?? '', 100);
        $correo = strtolower(limpiar($d['correo'] ?? '', 100));
        $telefono = limpiar($d['telefono'] ?? '', 20);
        $pass = (string)($d['contrasena'] ?? '');

        if (mb_strlen($nombre) < 3) {
            fallar('Escribe tu nombre (mínimo 3 letras).', 422);
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            fallar('Escribe un correo válido.', 422);
        }
        if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
            fallar('La contraseña debe tener mínimo 8 caracteres, con letras y números.', 422);
        }
        if ($telefono !== '' && !preg_match('/^[0-9 +\-]{7,20}$/', $telefono)) {
            fallar('El teléfono solo puede tener números.', 422);
        }
        if ($m->porCorreo($correo)) {
            fallar('Ese correo ya está registrado.', 409);
        }
        $id = $m->crear(['nombre' => $nombre, 'correo' => $correo, 'contrasena' => $pass, 'telefono' => $telefono ?: null, 'rol' => 'Cliente']);
        self::iniciarSesion($m, $m->porId($id));
        registrar_actividad($pdo, $id, 'REGISTRO', 'Cuenta nueva (Cliente)');
        responder(usuario_actual(), 201);
    }
}
