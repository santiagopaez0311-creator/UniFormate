<?php
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Empresa.php';

class AuthController
{
    private const RE_NOMBRE = '/^\p{L}+(?:[ \'\-]\p{L}+)*$/u';
    private const RE_TEL = '/^[0-9 +\-]{7,20}$/';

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
            case 'registro_admin':
                self::soloPost();
                self::registroAdmin($pdo, $m);
                            case 'correo_libre':
                $correo = strtolower(limpiar($_GET['correo'] ?? '', 100));
                responder(['libre' => filter_var($correo, FILTER_VALIDATE_EMAIL) !== false && !$m->porCorreo($correo)]);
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
                fallar('Acción no válida.', 404);
        }
    }

    /* ---------- Utilidades compartidas ---------- */

    private static function soloPost(): void
    {
        if (metodo() !== 'POST') {
            fallar('Método no permitido. Usa POST.', 405);
        }
    }

    private static function passValida(string $p): bool
    {
        return strlen($p) >= 8 && strlen($p) <= 72 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p);
    }

    // Valida y limpia los datos de una cuenta nueva (nombre, correo, teléfono, contraseña)
    private static function datosCuenta(array $d, Usuario $m): array
    {
        $nombre = trim((string)preg_replace('/\s+/u', ' ', limpiar($d['nombre'] ?? '', 100)));
        $correo = strtolower(limpiar($d['correo'] ?? '', 100));
        $telefono = limpiar($d['telefono'] ?? '', 20);
        $pass = (string)($d['contrasena'] ?? '');

        if (mb_strlen($nombre) < 3 || !preg_match(self::RE_NOMBRE, $nombre)) {
            fallar('El nombre solo puede contener letras (mínimo 3).', 422);
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            fallar('Escribe un correo válido.', 422);
        }
        if ($telefono !== '' && !preg_match(self::RE_TEL, $telefono)) {
            fallar('El teléfono solo puede tener números (7 a 20 caracteres).', 422);
        }
        if (!self::passValida($pass)) {
            fallar('La contraseña debe tener entre 8 y 72 caracteres, con letras y números.', 422);
        }
        if ($m->porCorreo($correo)) {
            fallar('Ese correo ya está registrado.', 409);
        }
        return ['nombre' => $nombre, 'correo' => $correo, 'telefono' => $telefono ?: null, 'contrasena' => $pass];
    }

    private static function crearCuenta(PDO $pdo, Usuario $m, array $c, string $rol, int $estado): int
    {
        try {
            $id = $m->crear($c + ['rol' => $rol, 'estado' => $estado]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // correo duplicado por registro simultáneo
                fallar('Ese correo ya está registrado.', 409);
            }
            throw $e;
        }
        registrar_actividad($pdo, $id, 'REGISTRO', 'Cuenta nueva (' . $rol . ')');
        return $id;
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

    /* ---------- Login ---------- */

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

    /* ---------- Registros (no inician sesión: después se ingresa por el login) ---------- */

    private static function registro(PDO $pdo, Usuario $m): never
    {
        $c = self::datosCuenta(entrada(), $m);
        self::crearCuenta($pdo, $m, $c, 'Cliente', 1);
        responder(['mensaje' => 'Cuenta creada. Ahora inicia sesión.'], 201);
    }

    private static function registroAdmin(PDO $pdo, Usuario $m): never
    {
        $c = self::datosCuenta(entrada(), $m);
        self::crearCuenta($pdo, $m, $c, 'Administrador', 0); // pendiente de aprobación
        responder(['mensaje' => 'Solicitud enviada. Un administrador debe aprobar tu cuenta antes de que puedas ingresar.'], 201);
    }

    private static function registroEmpresa(PDO $pdo, Usuario $m): never
    {
        $in = entrada();
        $in['telefono'] = $in['whatsapp'] ?? ''; // el WhatsApp sirve también como teléfono
        $c = self::datosCuenta($in, $m);

        $empresa = limpiar($in['empresa'] ?? '', 100);
        $nit = limpiar($in['nit'] ?? '', 30);
        $ubicacion = limpiar($in['ubicacion'] ?? '', 150);
        $whatsapp = limpiar($in['whatsapp'] ?? '', 15);

        if (mb_strlen($empresa) < 3) {
            fallar('Escribe el nombre de la empresa (mínimo 3 caracteres).', 422);
        }
        if (!preg_match('/^\d{6,12}(-\d)?$/', $nit)) {
            fallar('NIT no válido. Ejemplo: 900111222-3', 422);
        }
        if (mb_strlen($ubicacion) < 3) {
            fallar('Escribe la ubicación de la empresa.', 422);
        }
        if (!preg_match('/^\<d>9</d>$/', $whatsapp)) {
            fallar('El WhatsApp debe tener 9 dígitos.', 422);
        }

        $pdo->beginTransaction();
        try {
            // Queda inactiva (estado 0) hasta que un administrador la apruebe
            $idUsuario = $m->crear($c + ['rol' => 'Empresa', 'estado' => 0]);
            (new Empresa($pdo))->crear([
                'nombre' => $empresa, 'nit' => $nit, 'ubicacion' => $ubicacion, 'whatsapp' => $whatsapp,
                'telefono' => $whatsapp, 'correo' => $c['correo'], 'id_usuario' => $idUsuario, 'estado' => 0,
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

    /* ---------- Mi cuenta: actualizar y eliminar ---------- */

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

        if (mb_strlen($nombre) < 3 || !preg_match(self::RE_NOMBRE, $nombre)) {
            fallar('El nombre solo puede contener letras (mínimo 3).', 422);
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            fallar('Escribe un correo válido.', 422);
        }
        if ($telefono !== '' && !preg_match(self::RE_TEL, $telefono)) {
            fallar('El teléfono solo puede tener números (7 a 20 caracteres).', 422);
        }
        if ($nueva !== '' && !self::passValida($nueva)) {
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