<?php
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../models/Empresa.php';

class ProductoController
{
    public static function manejar(PDO $pdo): void
    {
        $m = new Producto($pdo);
        $id = (int)($_GET['id'] ?? 0);

        try {
            switch (metodo()) {
                case 'GET':
                    if (!empty($_GET['descontinuados'])) { // historial de prendas descontinuadas (panel)
                        $u = exigir_api(['Administrador', 'Empresa']);
                        responder($m->listarDescontinuados($u['rol'] === 'Empresa' ? (int)$u['empresa_id'] : null));
                    }
                    if ($id) {
                        $p = $m->obtener($id) ?? fallar('Producto no encontrado.', 404);
                        responder($p);
                    }
                    $f = [
                        'q' => limpiar($_GET['q'] ?? '', 60),
                        'programa' => limpiar($_GET['programa'] ?? '', 50),
                        'prenda' => limpiar($_GET['prenda'] ?? '', 50),
                        'empresa' => (int)($_GET['empresa'] ?? 0),
                    ];
                    $u = usuario_actual();
                    if (!empty($_GET['todos']) && $u && in_array($u['rol'], ['Administrador', 'Empresa'], true)) {
                        $f['todos'] = true;
                        if ($u['rol'] === 'Empresa') {
                            $f['empresa'] = (int)$u['empresa_id'];
                        }
                    }
                    responder($m->listar($f));

                case 'POST':
                    $u = exigir_api(['Administrador', 'Empresa']);
                    if (($_GET['accion'] ?? '') === 'restaurar') { // devuelve una prenda descontinuada al catálogo
                        $id || fallar('Falta el id de la prenda (?id=).', 422);
                        $actual = $m->obtener($id) ?? fallar('Producto no encontrado.', 404);
                        self::verificarDueno($u, $actual);
                        if (!$actual['descontinuado']) {
                            fallar('Esa prenda no está descontinuada.', 409);
                        }
                        $m->restaurar($id);
                        registrar_actividad($pdo, $u['id'], 'PRODUCTO_RESTAURAR', 'Producto #' . $id);
                        responder(['mensaje' => 'Prenda restaurada']);
                    }
                    $d = self::datos(entrada(), $u, true, $pdo);
                    $previo = $m->existe((int)$d['empresaId'], $d['prenda'], $d['programa']);
                    if ($previo) {
                        fallar($previo['descontinuado']
                            ? 'Esa prenda está descontinuada. Restáurala desde la pestaña «Descontinuadas».'
                            : 'Esa empresa ya tiene esa prenda para ese programa. Edítala en lugar de crearla de nuevo.', 409);
                    }
                    $nuevo = $m->crear($d);
                    registrar_actividad($pdo, $u['id'], 'PRODUCTO_CREAR', 'Producto #' . $nuevo);
                    responder($m->obtener($nuevo), 201);

                case 'PUT':
                    $u = exigir_api(['Administrador', 'Empresa']);
                    $id || fallar('Falta el id del producto (?id=).', 422);
                    $actual = $m->obtener($id) ?? fallar('Producto no encontrado.', 404);
                    self::verificarDueno($u, $actual);
                    if ($actual['descontinuado']) {
                        fallar('Esa prenda está descontinuada. Restáurala para poder editarla.', 409);
                    }
                    $m->actualizar($id, self::datos(entrada(), $u, false, $pdo));
                    registrar_actividad($pdo, $u['id'], 'PRODUCTO_EDITAR', 'Producto #' . $id);
                    responder($m->obtener($id));

                case 'DELETE': // NO borra: descontinúa (la prenda deja de verse, pero se conserva en la base de datos)
                    $u = exigir_api(['Administrador', 'Empresa']);
                    $id || fallar('Falta el id del producto (?id=).', 422);
                    $actual = $m->obtener($id) ?? fallar('Producto no encontrado.', 404);
                    self::verificarDueno($u, $actual);
                    if ($actual['descontinuado']) {
                        fallar('Esa prenda ya está descontinuada.', 409);
                    }
                    $m->descontinuar($id, (int)$u['id'], limpiar($_GET['motivo'] ?? '', 150));
                    registrar_actividad($pdo, $u['id'], 'PRODUCTO_DESCONTINUAR', 'Producto #' . $id);
                    responder(['mensaje' => 'Prenda descontinuada']);

                default:
                    fallar('Método no permitido.', 405);
            }
        } catch (PDOException $e) {
            error_sql($e);
        }
    }

    private static function verificarDueno(array $u, array $producto): void
    {
        if ($u['rol'] === 'Empresa' && (int)$u['empresa_id'] !== $producto['empresaId']) {
            fallar('Solo puedes modificar los productos de tu empresa.', 403);
        }
    }

    private static function datos(array $in, array $u, bool $crear, PDO $pdo): array
    {
        $d = [];
        if (array_key_exists('prenda', $in)) {
            if (!in_array($in['prenda'], Producto::PRENDAS, true)) {
                fallar('Prenda no válida. Opciones: ' . implode(', ', Producto::PRENDAS), 422);
            }
            $d['prenda'] = $in['prenda'];
        }
        if (array_key_exists('programa', $in)) {
            if (!in_array($in['programa'], Producto::PROGRAMAS, true)) {
                fallar('Programa no válido. Opciones: ' . implode(', ', Producto::PROGRAMAS), 422);
            }
            $d['programa'] = $in['programa'];
        }
        if (array_key_exists('calidad', $in)) {
            if (!in_array($in['calidad'], Producto::CALIDADES, true)) {
                fallar('Calidad no válida. Opciones: ' . implode(', ', Producto::CALIDADES), 422);
            }
            $d['calidad'] = $in['calidad'];
        }
        if (array_key_exists('precio', $in)) {
            if (!is_numeric($in['precio']) || $in['precio'] <= 0 || $in['precio'] > 99999999) {
                fallar('El precio debe ser un número mayor a cero.', 422);
            }
            $d['precio'] = round((float)$in['precio'], 2);
        }
        if (array_key_exists('tela', $in)) {
            $d['tela'] = limpiar($in['tela'], 100);
            if ($d['tela'] === '') {
                fallar('Escribe la tela de la prenda.', 422);
            }
        }
        foreach (['nombre' => 100, 'descripcion' => 255, 'talla' => 50, 'genero' => 30] as $k => $max) {
            if (array_key_exists($k, $in)) {
                $d[$k] = limpiar($in[$k], $max) ?: null;
            }
        }
        if (array_key_exists('disponible', $in)) {
            $d['disponible'] = (int)(bool)$in['disponible'];
        }
        if (array_key_exists('categoriaId', $in) && $in['categoriaId']) {
            $d['categoriaId'] = (int)$in['categoriaId'];
        }

        // la empresa dueña: el rol Empresa solo puede usar la suya
        if ($u['rol'] === 'Empresa') {
            if ($crear) {
                $d['empresaId'] = (int)$u['empresa_id'];
            }
        } elseif (array_key_exists('empresaId', $in)) {
            if (!(new Empresa($pdo))->obtener((int)$in['empresaId'])) {
                fallar('La empresa indicada no existe.', 422);
            }
            $d['empresaId'] = (int)$in['empresaId'];
        }

        if ($crear) {
            foreach (['empresaId', 'prenda', 'programa', 'precio', 'tela'] as $req) {
                if (empty($d[$req])) {
                    fallar("Falta el campo obligatorio: $req.", 422);
                }
            }
            $d['nombre'] = $d['nombre'] ?? ($d['prenda'] . ' ' . $d['programa']);
        }
        return $d;
    }
}