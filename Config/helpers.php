<?php
// Utilidades para los endpoints de la API (siempre responden JSON)
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/conexion.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

set_exception_handler(function (Throwable $e) {
    fallar(DEBUG ? $e->getMessage() : 'Error interno del servidor', 500);
});

function responder($datos = null, int $codigo = 200): never
{
    http_response_code($codigo);
    echo json_encode(['ok' => true, 'data' => $datos], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

function fallar(string $mensaje, int $codigo = 400): never
{
    http_response_code($codigo);
    echo json_encode(['ok' => false, 'error' => $mensaje], JSON_UNESCAPED_UNICODE);
    exit;
}

function metodo(): string
{
    return $_SERVER['REQUEST_METHOD'];
}

function entrada(): array
{
    static $datos = null;
    if ($datos === null) {
        $json = json_decode(file_get_contents('php://input'), true);
        $datos = is_array($json) ? $json : $_POST;
    }
    return $datos;
}

function limpiar($valor, int $max = 255): string
{
    return mb_substr(trim(strip_tags((string)$valor)), 0, $max);
}

function exigir_api(array $roles = []): array
{
    $u = usuario_actual();
    if (!$u) {
        fallar('Debes iniciar sesión.', 401);
    }
    if ($roles && !in_array($u['rol'], $roles, true)) {
        fallar('No tienes permiso para esta acción.', 403);
    }
    return $u;
}

function registrar_actividad(PDO $pdo, ?int $idUsuario, string $accion, string $descripcion = ''): void
{
    try {
        $pdo->prepare('INSERT INTO historial_actividad (id_usuario, accion, descripcion) VALUES (?, ?, ?)')
            ->execute([$idUsuario, $accion, mb_substr($descripcion, 0, 255)]);
    } catch (Throwable $e) {
        // el historial nunca debe romper la petición
    }
}

// Traduce errores de MySQL a mensajes claros
function error_sql(PDOException $e): never
{
    $msg = $e->getMessage();
    if ($e->getCode() === '45000' && preg_match('/\d+ (Error:.+)$/', $msg, $m)) {
        fallar($m[1], 422);
    }
    if (str_contains($msg, '1062')) {
        fallar('Ya existe un registro con esos datos (valor duplicado).', 409);
    }
    if (str_contains($msg, '1451')) {
        fallar('No se puede eliminar: tiene información relacionada.', 409);
    }
    if (str_contains($msg, '1452')) {
        fallar('Alguno de los datos relacionados no existe.', 422);
    }
    throw $e;
}
