<?php
// Reportes del sistema (solo Administrador).
//
//   GET /controllers/api/reportes.php?tipo=comparadas|precios|empresas|consultas&formato=json|csv|pdf
//     comparadas:                  empresas que los aprendices compararon en el período (por defecto, el último mes)
//     precios:                     &prenda=&programa=
//     comparadas, empresas, consultas:  &desde=AAAA-MM-DD&hasta=AAAA-MM-DD
//
//   formato=json -> datos para mostrar en pantalla
//   formato=csv  -> descarga del archivo CSV (se abre en Excel)
//   formato=pdf  -> igual que json; sirve para dejar registrado que se imprimió / guardó como PDF
//
// Cada generación se guarda en la tabla `reporte` (quién, qué reporte, cuándo y en qué formato).
class ReporteController
{
    public static function manejar(PDO $pdo): void
    {
        if (metodo() !== 'GET') {
            fallar('Método no permitido.', 405);
        }
        $u = exigir_api(['Administrador']);

        $tipo = (string)($_GET['tipo'] ?? 'comparadas');
        $formato = strtolower((string)($_GET['formato'] ?? 'json'));
        if (!in_array($formato, ['json', 'csv', 'pdf'], true)) {
            fallar('Formato no válido. Usa json, csv o pdf.', 422);
        }

        try {
            $rep = match ($tipo) {
                'comparadas' => self::comparadas($pdo),
                'precios' => self::precios($pdo),
                'empresas' => self::empresas($pdo),
                'consultas' => self::consultas($pdo),
                default => fallar('Tipo de reporte no válido.', 422),
            };
            self::registrar($pdo, (int)$u['id'], $rep['titulo'], $formato);

            if ($formato === 'csv') {
                self::csv($rep, $tipo);
            }
            responder([
                'tipo' => $tipo,
                'titulo' => $rep['titulo'],
                'columnas' => $rep['columnas'],
                'filas' => $rep['filas'],
                'filtros' => $rep['filtros'],
                'opciones' => self::opciones($pdo),
                'total' => count($rep['filas']),
                'generado' => date('d/m/Y H:i'),
                'generado_por' => $u['nombre'],
            ]);
        } catch (PDOException $e) {
            error_sql($e);
        }
    }

    /* ---------- Reporte 1: empresas comparadas por los aprendices en el período (por defecto, el último mes) ---------- */
    private static function comparadas(PDO $pdo): array
    {
        [$desde, $hasta] = self::rango();
        $columnas = [
            ['k' => 'empresa', 'label' => 'Empresa', 't' => 'text'],
            ['k' => 'ubicacion', 'label' => 'Ubicación', 't' => 'text'],
            ['k' => 'comparaciones', 'label' => 'Veces comparada', 't' => 'num'],
            ['k' => 'aprendices', 'label' => 'Aprendices distintos', 't' => 'num'],
            ['k' => 'ultima', 'label' => 'Última comparación', 't' => 'datetime'],
            ['k' => 'calificacion', 'label' => 'Calificación promedio', 't' => 'num'],
        ];
        // comparacion -> detalle_comparacion -> producto -> empresa (cada comparación guarda las prendas consultadas)
        $sql = 'SELECT e.nombre_empresa AS empresa, e.direccion AS ubicacion,
                       COUNT(DISTINCT cm.id_comparacion) AS comparaciones,
                       COUNT(DISTINCT cm.id_usuario) AS aprendices,
                       MAX(cm.fecha_comparacion) AS ultima,
                       (SELECT ROUND(AVG(c.puntuacion), 1) FROM calificacion c
                         WHERE c.id_empresa = e.id_empresa AND c.eliminada = 0) AS calificacion
                  FROM comparacion cm
                  INNER JOIN detalle_comparacion d ON d.id_comparacion = cm.id_comparacion
                  INNER JOIN producto p ON p.id_producto = d.id_producto
                  INNER JOIN empresa e ON e.id_empresa = p.id_empresa
                 WHERE DATE(cm.fecha_comparacion) BETWEEN ? AND ?
                   AND e.estado = 1
                 GROUP BY e.id_empresa, e.nombre_empresa, e.direccion
                 ORDER BY comparaciones DESC, ultima DESC, e.nombre_empresa';

        return [
            'titulo' => 'Empresas comparadas en el período',
            'columnas' => $columnas,
            'filas' => self::consultar($pdo, $sql, [$desde, $hasta], $columnas),
            'filtros' => ['Desde' => $desde, 'Hasta' => $hasta],
        ];
    }

    /* ---------- Reporte 2: precios por prenda (con filtros de prenda y programa) ---------- */
    private static function precios(PDO $pdo): array
    {
        $columnas = [
            ['k' => 'prenda', 'label' => 'Prenda', 't' => 'text'],
            ['k' => 'programa', 'label' => 'Programa', 't' => 'text'],
            ['k' => 'empresas', 'label' => 'Empresas que la ofrecen', 't' => 'num'],
            ['k' => 'precio_min', 'label' => 'Precio mínimo', 't' => 'money'],
            ['k' => 'precio_prom', 'label' => 'Precio promedio', 't' => 'money'],
            ['k' => 'precio_max', 'label' => 'Precio máximo', 't' => 'money'],
            ['k' => 'mas_economica', 'label' => 'Empresa más económica', 't' => 'text'],
        ];
        $prenda = limpiar($_GET['prenda'] ?? '', 50);
        $programa = limpiar($_GET['programa'] ?? '', 50);

        $where = ['p.disponibilidad = 1', 'p.descontinuado = 0', 'e.estado = 1'];
        $params = [];
        if ($prenda !== '') {
            $where[] = 'p.prenda = ?';
            $params[] = $prenda;
        }
        if ($programa !== '') {
            $where[] = 'p.programa = ?';
            $params[] = $programa;
        }

        // Agregación por prenda y programa. La subconsulta devuelve la empresa con el menor precio.
        $sql = 'SELECT p.prenda, p.programa,
                       COUNT(DISTINCT p.id_empresa) AS empresas,
                       MIN(p.precio) AS precio_min,
                       ROUND(AVG(p.precio), 0) AS precio_prom,
                       MAX(p.precio) AS precio_max,
                       (SELECT e2.nombre_empresa
                          FROM producto p2
                          INNER JOIN empresa e2 ON e2.id_empresa = p2.id_empresa
                         WHERE p2.prenda = p.prenda AND p2.programa = p.programa
                           AND p2.disponibilidad = 1 AND p2.descontinuado = 0 AND e2.estado = 1
                         ORDER BY p2.precio ASC, e2.nombre_empresa ASC
                         LIMIT 1) AS mas_economica
                  FROM producto p
                  INNER JOIN empresa e ON e.id_empresa = p.id_empresa
                 WHERE ' . implode(' AND ', $where) . '
                 GROUP BY p.prenda, p.programa
                 ORDER BY p.prenda, p.programa';

        return [
            'titulo' => 'Precios por prenda',
            'columnas' => $columnas,
            'filas' => self::consultar($pdo, $sql, $params, $columnas),
            'filtros' => ['Prenda' => $prenda !== '' ? $prenda : 'Todas', 'Programa' => $programa !== '' ? $programa : 'Todos'],
        ];
    }

    /* ---------- Reporte 3: ranking de empresas (el rango de fechas cuenta las comparaciones) ---------- */
    private static function empresas(PDO $pdo): array
    {
        [$desde, $hasta] = self::rango();
        $columnas = [
            ['k' => 'empresa', 'label' => 'Empresa', 't' => 'text'],
            ['k' => 'ubicacion', 'label' => 'Ubicación', 't' => 'text'],
            ['k' => 'prendas', 'label' => 'Prendas disponibles', 't' => 'num'],
            ['k' => 'calificacion', 'label' => 'Calificación promedio', 't' => 'num'],
            ['k' => 'resenas', 'label' => 'Reseñas', 't' => 'num'],
            ['k' => 'entrega', 'label' => 'Entrega (días)', 't' => 'num'],
            ['k' => 'comparaciones', 'label' => 'Veces comparada', 't' => 'num'],
        ];
        $sql = 'SELECT e.nombre_empresa AS empresa, e.direccion AS ubicacion,
                       (SELECT COUNT(*) FROM producto x
                         WHERE x.id_empresa = e.id_empresa AND x.disponibilidad = 1 AND x.descontinuado = 0) AS prendas,
                       (SELECT ROUND(AVG(c.puntuacion), 1) FROM calificacion c
                         WHERE c.id_empresa = e.id_empresa AND c.eliminada = 0) AS calificacion,
                       (SELECT COUNT(*) FROM calificacion c
                         WHERE c.id_empresa = e.id_empresa AND c.eliminada = 0) AS resenas,
                       e.dias_entrega AS entrega,
                       (SELECT COUNT(DISTINCT d.id_comparacion)
                          FROM detalle_comparacion d
                          INNER JOIN producto x ON x.id_producto = d.id_producto
                          INNER JOIN comparacion cm ON cm.id_comparacion = d.id_comparacion
                         WHERE x.id_empresa = e.id_empresa
                           AND DATE(cm.fecha_comparacion) BETWEEN ? AND ?) AS comparaciones
                  FROM empresa e
                 WHERE e.estado = 1
                 ORDER BY calificacion DESC, comparaciones DESC, e.nombre_empresa';

        return [
            'titulo' => 'Ranking de empresas',
            'columnas' => $columnas,
            'filas' => self::consultar($pdo, $sql, [$desde, $hasta], $columnas),
            'filtros' => ['Comparaciones desde' => $desde, 'hasta' => $hasta],
        ];
    }

    /* ---------- Reporte 4: comparaciones realizadas por día ---------- */
    private static function consultas(PDO $pdo): array
    {
        [$desde, $hasta] = self::rango();
        $columnas = [
            ['k' => 'fecha', 'label' => 'Fecha', 't' => 'date'],
            ['k' => 'comparaciones', 'label' => 'Comparaciones', 't' => 'num'],
            ['k' => 'usuarios', 'label' => 'Aprendices distintos', 't' => 'num'],
        ];
        $sql = 'SELECT DATE(cm.fecha_comparacion) AS fecha,
                       COUNT(*) AS comparaciones,
                       COUNT(DISTINCT cm.id_usuario) AS usuarios
                  FROM comparacion cm
                 WHERE DATE(cm.fecha_comparacion) BETWEEN ? AND ?
                 GROUP BY DATE(cm.fecha_comparacion)
                 ORDER BY fecha DESC';

        return [
            'titulo' => 'Comparaciones por día',
            'columnas' => $columnas,
            'filas' => self::consultar($pdo, $sql, [$desde, $hasta], $columnas),
            'filtros' => ['Desde' => $desde, 'Hasta' => $hasta],
        ];
    }

    /* ---------- Utilidades ---------- */

    // Ejecuta la consulta (preparada) y convierte a número las columnas numéricas
    private static function consultar(PDO $pdo, string $sql, array $params, array $columnas): array
    {
        $s = $pdo->prepare($sql);
        $s->execute($params);
        $filas = $s->fetchAll();
        foreach ($filas as &$f) {
            foreach ($columnas as $c) {
                if (in_array($c['t'], ['money', 'num'], true) && $f[$c['k']] !== null) {
                    $f[$c['k']] += 0;
                }
            }
        }
        unset($f);
        return $filas;
    }

    // Valores para llenar los filtros de la pantalla (salen de la base de datos, no están escritos a mano)
    private static function opciones(PDO $pdo): array
    {
        return [
            'prendas' => $pdo->query('SELECT DISTINCT prenda FROM producto WHERE descontinuado = 0 ORDER BY prenda')->fetchAll(PDO::FETCH_COLUMN),
            'programas' => $pdo->query('SELECT DISTINCT programa FROM producto WHERE descontinuado = 0 ORDER BY programa')->fetchAll(PDO::FETCH_COLUMN),
        ];
    }

    private static function fecha(string $clave, string $porDefecto): string
    {
        $v = (string)($_GET[$clave] ?? '');
        if ($v === '') {
            return $porDefecto;
        }
        $d = DateTime::createFromFormat('Y-m-d', $v);
        if (!$d || $d->format('Y-m-d') !== $v) {
            fallar("La fecha '$clave' no es válida (usa AAAA-MM-DD).", 422);
        }
        return $v;
    }

    // Rango de fechas; por defecto, los últimos 30 días
    private static function rango(): array
    {
        $desde = self::fecha('desde', date('Y-m-d', strtotime('-30 days')));
        $hasta = self::fecha('hasta', date('Y-m-d'));
        if ($desde > $hasta) {
            fallar('La fecha "desde" no puede ser mayor que "hasta".', 422);
        }
        return [$desde, $hasta];
    }

    private static function registrar(PDO $pdo, int $idUsuario, string $titulo, string $formato): void
    {
        try {
            $pdo->prepare('INSERT INTO reporte (id_usuario, tipo_reporte, formato) VALUES (?, ?, ?)')
                ->execute([$idUsuario, $titulo, $formato === 'json' ? 'PANTALLA' : strtoupper($formato)]);
        } catch (Throwable $e) {
            // el registro del reporte nunca debe impedir mostrarlo
        }
    }

    private static function csv(array $rep, string $tipo): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="reporte-' . $tipo . '-' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // para que Excel lea bien las tildes
        fputcsv($out, array_column($rep['columnas'], 'label'), ';');
        foreach ($rep['filas'] as $f) {
            $linea = [];
            foreach ($rep['columnas'] as $c) {
                $v = $f[$c['k']];
                $linea[] = is_float($v) ? str_replace('.', ',', (string)$v) : $v; // coma decimal para Excel en español
            }
            fputcsv($out, $linea, ';');
        }
        fclose($out);
        exit;
    }
}