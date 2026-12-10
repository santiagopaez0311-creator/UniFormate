<?php
// GET comparar.php?empresas=1,2,3  -> cuadro comparativo (precio, diferencia, tela, calidad, calificación, entrega)
require_once __DIR__ . '/../../Config/helpers.php';
require_once __DIR__ . '/../../models/Empresa.php';
require_once __DIR__ . '/../../models/Producto.php';

if (metodo() !== 'GET') {
    fallar('Método no permitido.', 405);
}

$ids = array_values(array_unique(array_map('intval', array_filter(explode(',', $_GET['empresas'] ?? '')))));
if (count($ids) < 2 || count($ids) > 4) {
    fallar('Selecciona de 2 a 4 empresas para comparar.', 422);
}

$porId = [];
foreach ((new Empresa($pdo))->listar(true, $ids) as $e) {
    $porId[$e['id']] = $e;
}
foreach ($ids as $id) {
    if (!isset($porId[$id])) {
        fallar("La empresa #$id no existe o está inactiva.", 404);
    }
}

$niv = ['Standard' => 1, 'Alta' => 2, 'Premium' => 3];
$nom = [1 => 'Standard', 2 => 'Alta', 3 => 'Premium'];

// productos disponibles de las empresas elegidas (las prendas descontinuadas no se comparan)
$in = implode(',', array_fill(0, count($ids), '?'));
$s = $pdo->prepare("SELECT id_producto, id_empresa, prenda, tela, calidad, precio FROM producto WHERE disponibilidad = 1 AND descontinuado = 0 AND id_empresa IN ($in)");
$s->execute($ids);

$mat = [];      // $mat[prenda][empresa] = producto más barato de esa prenda
$nivelesEmp = []; // niveles de calidad por empresa (para el promedio)
foreach ($s->fetchAll() as $r) {
    $r['precio'] = (float)$r['precio'];
    $e = (int)$r['id_empresa'];
    $nivelesEmp[$e][] = $niv[$r['calidad']] ?? 1;
    $actual = $mat[$r['prenda']][$e] ?? null;
    if (!$actual || $r['precio'] < $actual['precio']) {
        $mat[$r['prenda']][$e] = $r;
    }
}

// elige los mejores (ids) de un conjunto; [] si no hay con qué comparar o todos son iguales
$mejores = function (array $vals, bool $mayor): array {
    $v = array_filter($vals, fn($x) => $x !== null);
    if (count($v) < 2 || count(array_unique($v)) === 1) {
        return [];
    }
    $t = $mayor ? max($v) : min($v);
    return array_keys(array_filter($v, fn($x) => $x == $t));
};

$ordenPrendas = array_merge(Producto::PRENDAS, array_diff(array_keys($mat), Producto::PRENDAS));
$prendas = [];
$ganadas = array_fill_keys($ids, 0);
$sobrecosto = array_fill_keys($ids, 0.0);
$comparables = 0;

foreach ($ordenPrendas as $prenda) {
    if (empty($mat[$prenda])) {
        continue;
    }
    $precios = array_map(fn($x) => $x['precio'], $mat[$prenda]);
    $niveles = array_map(fn($x) => $niv[$x['calidad']] ?? 1, $mat[$prenda]);
    $comparable = count($precios) >= 2;
    $min = min($precios);
    $mejorPrecio = $mejores($precios, false);
    $mejorCalidad = $mejores($niveles, true);
    if ($comparable) {
        $comparables++;
    }
    $items = [];
    foreach ($ids as $id) {
        if (!isset($mat[$prenda][$id])) {
            $items[] = null;
            continue;
        }
        $x = $mat[$prenda][$id];
        $dif = round($x['precio'] - $min, 2);
        $pct = $min > 0 ? round($dif / $min * 100, 1) : 0;
        if (in_array($id, $mejorPrecio, true)) {
            $ganadas[$id]++;
        }
        if ($comparable) {
            $sobrecosto[$id] += $pct;
        }
        $items[] = [
            'empresa_id' => $id,
            'producto_id' => (int)$x['id_producto'],
            'precio' => $x['precio'],
            'tela' => $x['tela'],
            'calidad' => $x['calidad'],
            'calidad_nivel' => $niv[$x['calidad']] ?? 1,
            'diferencia' => $dif,
            'diferencia_pct' => $pct,
            'mejor_precio' => in_array($id, $mejorPrecio, true),
            'mejor_calidad' => in_array($id, $mejorCalidad, true),
        ];
    }
    $prendas[] = ['prenda' => $prenda, 'comparable' => $comparable, 'precio_minimo' => $min, 'items' => $items];
}

// datos por empresa
$calidadProm = [];
foreach ($ids as $id) {
    $calidadProm[$id] = !empty($nivelesEmp[$id]) ? round(array_sum($nivelesEmp[$id]) / count($nivelesEmp[$id]), 2) : null;
}
$bCal = $mejores(array_map(fn($e) => $e['calificacion'], $porId), true);
$bEnt = $mejores(array_map(fn($e) => $e['entrega'], $porId), false);
$bGen = $mejores($calidadProm, true);

$empresas = [];
foreach ($ids as $id) {
    $e = $porId[$id];
    $e['calidad_general'] = $calidadProm[$id] !== null ? $nom[max(1, min(3, (int)round($calidadProm[$id])))] : '—';
    $e['calidad_nivel'] = $calidadProm[$id];
    $e['prendas_mas_baratas'] = $ganadas[$id];
    $e['mejor_calificacion'] = in_array($id, $bCal, true);
    $e['entrega_mas_rapida'] = in_array($id, $bEnt, true);
    $e['mejor_calidad_general'] = in_array($id, $bGen, true);
    $empresas[] = $e;
}

$nombres = fn(array $lista) => $lista ? implode(' / ', array_map(fn($i) => $porId[$i]['nombre'], $lista)) : null;
$pack = fn(array $lista, string $detalle) => $lista ? ['id' => $lista[0], 'nombre' => $nombres($lista), 'detalle' => $detalle] : null;

// empresa más económica: la que gana en más prendas; desempata el menor sobrecosto acumulado
$economica = [];
if ($comparables > 0 && max($ganadas) > 0) {
    $maxG = max($ganadas);
    $cand = array_keys(array_filter($ganadas, fn($g) => $g === $maxG));
    $minS = min(array_map(fn($i) => $sobrecosto[$i], $cand));
    $economica = array_values(array_filter($cand, fn($i) => $sobrecosto[$i] == $minS));
}

$resumen = [
    'mas_economica' => $pack($economica, $economica ? 'Más barata en ' . $ganadas[$economica[0]] . ' de ' . $comparables . ' prendas comparables' : ''),
    'mejor_calidad' => $pack($bGen, $bGen ? 'Calidad promedio: ' . $empresas[array_search($bGen[0], $ids)]['calidad_general'] : ''),
    'mejor_calificada' => $pack($bCal, $bCal ? '★ ' . $porId[$bCal[0]]['calificacion'] : ''),
    'entrega_rapida' => $pack($bEnt, $bEnt ? $porId[$bEnt[0]]['entrega'] . ' días' : ''),
];

// guarda la consulta en la BD (solo si hay sesión)
if ($u = usuario_actual()) {
    try {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO comparacion (id_usuario) VALUES (?)')->execute([$u['id']]);
        $idc = (int)$pdo->lastInsertId();
        $ins = $pdo->prepare('INSERT INTO detalle_comparacion (id_comparacion, id_producto, precio_consultado) VALUES (?, ?, ?)');
        foreach ($prendas as $p) {
            foreach ($p['items'] as $i) {
                if ($i) {
                    $ins->execute([$idc, $i['producto_id'], $i['precio']]);
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}

responder(['empresas' => $empresas, 'prendas' => $prendas, 'resumen' => $resumen]);