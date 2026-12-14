<?php
class Producto
{
    public const PRENDAS = ['Overol', 'Chaqueta', 'Bata', 'Pantalón', 'Botas', 'Camisa'];
    public const PROGRAMAS = ['ADSO', 'Salud', 'Mantenimiento', 'General'];
    public const CALIDADES = ['Standard', 'Alta', 'Premium'];

    // clave de la API => columna en la BD
    public const CAMPOS = [
        'empresaId' => 'id_empresa', 'categoriaId' => 'id_categoria', 'prenda' => 'prenda', 'programa' => 'programa',
        'nombre' => 'nombre_producto', 'descripcion' => 'descripcion', 'talla' => 'talla', 'genero' => 'genero',
        'precio' => 'precio', 'tela' => 'tela', 'calidad' => 'calidad', 'disponible' => 'disponibilidad'
    ];

    private const SELECT = 'SELECT p.id_producto AS id, p.id_empresa AS empresaId, e.nombre_empresa AS empresa, p.id_categoria AS categoriaId,
        p.prenda, p.programa, p.nombre_producto AS nombre, p.descripcion, p.talla, p.genero, p.precio, p.tela, p.calidad,
        p.disponibilidad AS disponible, p.descontinuado
        FROM producto p INNER JOIN empresa e ON e.id_empresa = p.id_empresa';

    public function __construct(private PDO $pdo) {}

    private function normalizar(array $r): array
    {
        $r['id'] = (int)$r['id'];
        $r['empresaId'] = (int)$r['empresaId'];
        $r['categoriaId'] = (int)$r['categoriaId'];
        $r['precio'] = (float)$r['precio'];
        $r['disponible'] = (int)$r['disponible'];
        $r['descontinuado'] = (int)$r['descontinuado'];
        return $r;
    }

    // Prendas que se muestran. Las descontinuadas NUNCA aparecen aquí: siguen guardadas en la base de datos.
    public function listar(array $f = []): array
    {
        $where = ['p.descontinuado = 0'];
        $p = [];
        if (empty($f['todos'])) { // catálogo público: solo empresas activas y prendas disponibles
            $where[] = 'e.estado = 1';
            $where[] = 'p.disponibilidad = 1';
        }
        if (!empty($f['empresa'])) {
            $where[] = 'p.id_empresa = ?';
            $p[] = (int)$f['empresa'];
        }
        if (!empty($f['programa'])) {
            $where[] = 'p.programa = ?';
            $p[] = $f['programa'];
        }
        if (!empty($f['prenda'])) {
            $where[] = 'p.prenda = ?';
            $p[] = $f['prenda'];
        }
        if (!empty($f['q'])) {
            $like = '%' . $f['q'] . '%';
            $where[] = '(e.nombre_empresa LIKE ? OR e.direccion LIKE ? OR p.prenda LIKE ? OR p.programa LIKE ? OR p.tela LIKE ? OR p.nombre_producto LIKE ?)';
            array_push($p, $like, $like, $like, $like, $like, $like);
        }
        $s = $this->pdo->prepare(self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY e.id_empresa, p.prenda, p.programa');
        $s->execute($p);
        return array_map([$this, 'normalizar'], $s->fetchAll());
    }

    public function obtener(int $id): ?array
    {
        $s = $this->pdo->prepare(self::SELECT . ' WHERE p.id_producto = ?');
        $s->execute([$id]);
        $r = $s->fetch();
        return $r ? $this->normalizar($r) : null;
    }

    // ¿Ya existe esa prenda para esa empresa y programa? (incluye las descontinuadas: la clave única las cuenta)
    public function existe(int $empresa, string $prenda, string $programa): ?array
    {
        $s = $this->pdo->prepare('SELECT id_producto, descontinuado FROM producto WHERE id_empresa = ? AND prenda = ? AND programa = ?');
        $s->execute([$empresa, $prenda, $programa]);
        return $s->fetch() ?: null;
    }

    private function armar(array $d): array
    {
        $cols = [];
        $vals = [];
        foreach (self::CAMPOS as $k => $col) {
            if (array_key_exists($k, $d)) {
                $cols[] = $col;
                $vals[] = $d[$k];
            }
        }
        return [$cols, $vals];
    }

    public function crear(array $d): int
    {
        [$cols, $vals] = $this->armar($d);
        $sql = 'INSERT INTO producto (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
        $this->pdo->prepare($sql)->execute($vals);
        return (int)$this->pdo->lastInsertId();
    }

    public function actualizar(int $id, array $d): void
    {
        [$cols, $vals] = $this->armar($d);
        if (!$cols) {
            return;
        }
        $vals[] = $id;
        $this->pdo->prepare('UPDATE producto SET ' . implode(' = ?, ', $cols) . ' = ? WHERE id_producto = ?')->execute($vals);
    }

    // Baja lógica: la prenda NO se borra. Queda descontinuada y se anota en producto_descontinuado.
    public function descontinuar(int $id, ?int $idUsuario, string $motivo = ''): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE producto SET descontinuado = 1, disponibilidad = 0 WHERE id_producto = ?')->execute([$id]);
            $this->pdo->prepare('INSERT INTO producto_descontinuado (id_producto, id_usuario, motivo) VALUES (?, ?, ?)')
                ->execute([$id, $idUsuario, $motivo !== '' ? $motivo : null]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function restaurar(int $id): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('UPDATE producto SET descontinuado = 0, disponibilidad = 1 WHERE id_producto = ?')->execute([$id]);
            $this->pdo->prepare('UPDATE producto_descontinuado SET restaurado_en = NOW() WHERE id_producto = ? AND restaurado_en IS NULL')->execute([$id]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // Prendas descontinuadas que siguen sin restaurarse (de una empresa o de todas)
    public function listarDescontinuados(?int $empresa = null): array
    {
        $sql = "SELECT p.id_producto AS id, e.nombre_empresa AS empresa, p.prenda, p.programa, p.precio, p.tela, p.calidad,
                       d.motivo, DATE_FORMAT(d.fecha, '%d/%m/%Y %H:%i') AS fecha, u.nombre AS por
                  FROM producto_descontinuado d
                  INNER JOIN producto p ON p.id_producto = d.id_producto
                  INNER JOIN empresa e ON e.id_empresa = p.id_empresa
                  LEFT JOIN usuario u ON u.id_usuario = d.id_usuario
                 WHERE d.restaurado_en IS NULL" . ($empresa ? ' AND p.id_empresa = ?' : '') . '
                 ORDER BY d.fecha DESC';
        $s = $this->pdo->prepare($sql);
        $s->execute($empresa ? [$empresa] : []);
        return array_map(function ($r) {
            $r['id'] = (int)$r['id'];
            $r['precio'] = (float)$r['precio'];
            return $r;
        }, $s->fetchAll());
    }
}