<?php
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Empresa.php';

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
            case 'registro_empresa':
                self::soloPost();
                self::registroEmpresa($pdo, $m);
            case 'perfil':
                $u = exigir_api(['Cliente', 'Empresa', 'Administrador']);
                $fila = $m->porId((int)$u['id']) ?? fallar('Usuario no encontrado.', 404);
                responder(['nombre' => $fila['nombre'], 'correo' => $fila['correo'], 'telefono' => $fila['telefono'], 'rol' => $fila['rol']]);
            case 'actualizar':
                self::soloPost();
                self::actualizar($pdo, $m);
            case 'eliminar_cuenta':
                self::soloPost();
                self::eliminarCuenta($pdo, $m);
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
                fallar('Acción no válida. Usa ?accion=login|registro|registro_empresa|perfil|actualizar|eliminar_cuenta|logout|yo', 404);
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
        if ($u && !(int)$u['estado'] && password_verify($pass, $u['contrasena'])) {
            fallar('Tu cuenta está pendiente de aprobación o desactivada.', 403);
        }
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
        $nombre = trim((string)preg_replace('/\s+/u', ' ', limpiar($d['nombre'] ?? '', 100)));
        $correo = strtolower(limpiar($d['correo'] ?? '', 100));
        $telefono = limpiar($d['telefono'] ?? '', 20);
        $pass = (string)($d['contrasena'] ?? '');

        if (!preg_match('/^\p{L}+(?:[ \'\-]\p{L}+)*$/u', $nombre)) {
            fallar('El nombre solo puede contener letras.', 422);
        }
        if (mb_strlen($nombre) < 3) {
            fallar('Escribe tu nombre (mínimo 3 letras).', 422);
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            fallar('Escribe un correo válido.', 422);
        }
        if (strlen($pass) < 8 || strlen($pass) > 72 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
            fallar('La contraseña debe tener entre 8 y 72 caracteres, con letras y números.', 422);
        }
        if ($telefono !== '' && !preg_match('/^[0-9 +\-]{7,20}$/', $telefono)) {
            fallar('El teléfono solo puede tener números (7 a 20 caracteres).', 422);
        }
        if ($m->porCorreo($correo)) {
            fallar('Ese correo ya está registrado.', 409);
        }
        try {
            $id = $m->crear(['nombre' => $nombre, 'correo' => $correo, 'contrasena' => $pass, 'telefono' => $telefono ?: null, 'rol' => 'Cliente']);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // correo duplicado por registro simultáneo
                fallar('Ese correo ya está registrado.', 409);
            }
            throw $e;
        }
        self::iniciarSesion($m, $m->porId($id));
        registrar_actividad($pdo, $id, 'REGISTRO', 'Cuenta nueva (Cliente)');
        responder(usuario_actual(), 201);
    }

    private static function registroEmpresa(PDO $pdo, Usuario $m): never
    {
        $d = entrada();
        $empresa = limpiar($d['empresa'] ?? '', 100);
        $nit = limpiar($d['nit'] ?? '', 30);
        $ubicacion = limpiar($d['ubicacion'] ?? '', 150);
        $whatsapp = limpiar($d['whatsapp'] ?? '', 15);
        $nombre = trim((string)preg_replace('/\s+/u', ' ', limpiar($d['nombre'] ?? '', 100)));
        $correo = strtolower(limpiar($d['correo'] ?? '', 100));
        $pass = (string)($d['contrasena'] ?? '');

        if (mb_strlen($empresa) < 3) {
            fallar('Escribe el nombre de la empresa (mínimo 3 caracteres).', 422);
        }
        if (!preg_match('/^\d{6,12}(-\d)?$/', $nit)) {
            fallar('NIT no válido. Ejemplo: 900111222-3', 422);
        }
        if (mb_strlen($ubicacion) < 3) {
            fallar('Escribe la ubicación de la empresa.', 422);
        }
        if (!preg_match('/^\d{10}$/', $whatsapp)) {
            fallar('El WhatsApp debe tener 10 dígitos.', 422);
        }
        if (mb_strlen($nombre) < 3 || !preg_match('/^\p{L}+(?:[ \'\-]\p{L}+)*$/u', $nombre)) {
            fallar('El nombre del responsable solo puede contener letras.', 422);
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            fallar('Escribe un correo válido.', 422);
        }
        if (strlen($pass) < 8 || strlen($pass) > 72 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
            fallar('La contraseña debe tener entre 8 y 72 caracteres, con letras y números.', 422);
        }
        if ($m->porCorreo($correo)) {
            fallar('Ese correo ya está registrado.', 409);
        }

        $pdo->beginTransaction();
        try {
            // Queda inactiva (estado 0) hasta que un administrador la apruebe
            $idUsuario = $m->crear(['nombre' => $nombre, 'correo' => $correo, 'contrasena' => $pass, 'telefono' => $whatsapp, 'rol' => 'Empresa', 'estado' => 0]);
            (new Empresa($pdo))->crear([
                'nombre' => $empresa, 'nit' => $nit, 'ubicacion' => $ubicacion, 'whatsapp' => $whatsapp,
                'telefono' => $whatsapp, 'correo' => $correo, 'id_usuario' => $idUsuario, 'estado' => 0,
            ]);
            $pdo->commit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->getCode() === '23000') {
                fallar('Ese correo o ese NIT ya están registrados.', 409);
            }
            throw $e;
        }
        registrar_actividad($pdo, $idUsuario, 'REGISTRO_EMPRESA', 'Solicitud pendiente: ' . $empresa);
        responder(['mensaje' => 'Solicitud enviada. Un administrador revisará tu empresa y activará tu cuenta.'], 201);
    }

    private static function actualizar(PDO $pdo, Usuario $m): never
    {
        $u = exigir_api(['Cliente', 'Empresa', 'Administrador']);
        $d = entrada();
        $fila = $m->porId((int)$u['id']) ?? fallar('Usuario no encontrado.', 404);
        if (!password_verify((string)($d['contrasena_actual'] ?? ''), $fila['contrasena'])) {
            fallar('La contraseña actual no es correcta.', 403);
        }
        $nombre = trim((string)preg_replace('/\s+/u', ' ', limpiar($d['nombre'] ?? '', 100)));
        $correo = strtolower(limpiar($d['correo'] ?? '', 100));
        $telefono = limpiar($d['telefono'] ?? '', 20);
        $nueva = (string)($d['contrasena_nueva'] ?? '');

        if (mb_strlen($nombre) < 3 || !preg_match('/^\p{L}+(?:[ \'\-]\p{L}+)*$/u', $nombre)) {
            fallar('El nombre solo puede contener letras (mínimo 3).', 422);
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            fallar('Escribe un correo válido.', 422);
        }
        if ($telefono !== '' && !preg_match('/^[0-9 +\-]{7,20}$/', $telefono)) {
            fallar('El teléfono solo puede tener números (7 a 20 caracteres).', 422);
        }
        if ($nueva !== '' && (strlen($nueva) < 8 || strlen($nueva) > 72 || !preg_match('/[A-Za-z]/', $nueva) || !preg_match('/\d/', $nueva))) {
            fallar('La nueva contraseña debe tener entre 8 y 72 caracteres, con letras y números.', 422);
        }
        $otro = $m->porCorreo($correo);
        if ($otro && (int)$otro['id_usuario'] !== (int)$u['id']) {
            fallar('Ese correo ya está registrado.', 409);
        }

        $cambios = ['nombre' => $nombre, 'correo' => $correo, 'telefono' => $telefono ?: null];
        if ($nueva !== '') {
            $cambios['contrasena'] = $nueva;
        }
        try {
            $m->actualizar((int)$u['id'], $cambios);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                fallar('Ese correo ya está registrado.', 409);
            }
            throw $e;
        }
        $_SESSION['usuario']['nombre'] = $nombre;
        $_SESSION['usuario']['correo'] = $correo;
        registrar_actividad($pdo, (int)$u['id'], 'PERFIL_EDITAR', 'Actualizó sus datos');
        responder(usuario_actual());
    }

    private static function eliminarCuenta(PDO $pdo, Usuario $m): never
    {
        $u = exigir_api(['Cliente', 'Empresa', 'Administrador']);
        if ($u['rol'] !== 'Cliente') {
            fallar('Solo los aprendices pueden eliminar su propia cuenta. Pídele al administrador que gestione la tuya.', 403);
        }
        $d = entrada();
        $fila = $m->porId((int)$u['id']) ?? fallar('Usuario no encontrado.', 404);
        if (!password_verify((string)($d['contrasena_actual'] ?? ''), $fila['contrasena'])) {
            fallar('La contraseña actual no es correcta.', 403);
        }
        $m->eliminar((int)$u['id']);
        $_SESSION = [];
        session_destroy();
        responder(['mensaje' => 'Cuenta eliminada']);
    }
}