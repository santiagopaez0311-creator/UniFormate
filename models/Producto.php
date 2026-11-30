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
        p.disponibilidad AS disponible
        FROM producto p INNER JOIN empresa e ON e.id_empresa = p.id_empresa';

    public function __construct(private PDO $pdo) {}

    private function normalizar(array $r): array
    {
        $r['id'] = (int)$r['id'];
        $r['empresaId'] = (int)$r['empresaId'];
        $r['categoriaId'] = (int)$r['categoriaId'];
        $r['precio'] = (float)$r['precio'];
        $r['disponible'] = (int)$r['disponible'];
        return $r;
    }

    public function listar(array $f = []): array
    {        // Catálogo público: solo empresas activas y prendas disponibles. Panel (todos): todo lo de la empresa.
        $where = empty($f['todos']) ? ['e.estado = 1', 'p.disponibilidad = 1'] : ['1 = 1'];
        $p = [];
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

    public function eliminar(int $id): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('DELETE FROM detalle_comparacion WHERE id_producto = ?')->execute([$id]);
            $this->pdo->prepare('DELETE FROM producto WHERE id_producto = ?')->execute([$id]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
