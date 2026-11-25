<?php
class Empresa
{
    // clave de la API => columna en la BD
    public const CAMPOS = [
        'nombre' => 'nombre_empresa', 'slogan' => 'slogan', 'ubicacion' => 'direccion',
        'whatsapp' => 'whatsapp', 'telefono' => 'telefono', 'correo' => 'correo', 'nit' => 'nit',
        'descripcion' => 'descripcion', 'entrega' => 'dias_entrega', 'estado' => 'estado', 'id_usuario' => 'id_usuario'
    ];

    private const SELECT = 'SELECT e.id_empresa AS id, e.nombre_empresa AS nombre, e.slogan, e.direccion AS ubicacion,
        e.whatsapp, e.telefono, e.correo, e.nit, e.descripcion, e.dias_entrega AS entrega, e.estado, e.id_usuario,
        ROUND(AVG(c.puntuacion), 1) AS calificacion, COUNT(c.id_calificacion) AS n_resenas
        FROM empresa e LEFT JOIN calificacion c ON c.id_empresa = e.id_empresa';

    public function __construct(private PDO $pdo) {}

    private function normalizar(array $r): array
    {
        $r['id'] = (int)$r['id'];
        $r['id_usuario'] = (int)$r['id_usuario'];
        $r['entrega'] = (int)$r['entrega'];
        $r['estado'] = (int)$r['estado'];
        $r['n_resenas'] = (int)$r['n_resenas'];
        $r['calificacion'] = $r['calificacion'] === null ? null : (float)$r['calificacion'];
        return $r;
    }

    public function listar(bool $soloActivas = true, ?array $ids = null): array
    {
        $where = [];
        $p = [];
        if ($soloActivas) {
            $where[] = 'e.estado = 1';
        }
        if ($ids) {
            $where[] = 'e.id_empresa IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $p = array_merge($p, $ids);
        }
        $sql = self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' GROUP BY e.id_empresa ORDER BY e.id_empresa';
        $s = $this->pdo->prepare($sql);
        $s->execute($p);
        return array_map([$this, 'normalizar'], $s->fetchAll());
    }

    public function obtener(int $id): ?array
    {
        $s = $this->pdo->prepare(self::SELECT . ' WHERE e.id_empresa = ? GROUP BY e.id_empresa');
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
        $sql = 'INSERT INTO empresa (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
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
        $this->pdo->prepare('UPDATE empresa SET ' . implode(' = ?, ', $cols) . ' = ? WHERE id_empresa = ?')->execute($vals);
    }

    public function eliminar(int $id): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('DELETE FROM detalle_comparacion WHERE id_producto IN (SELECT id_producto FROM producto WHERE id_empresa = ?)')->execute([$id]);
            $this->pdo->prepare('DELETE FROM producto WHERE id_empresa = ?')->execute([$id]);
            $this->pdo->prepare('DELETE FROM calificacion WHERE id_empresa = ?')->execute([$id]);
            $this->pdo->prepare('DELETE FROM empresa WHERE id_empresa = ?')->execute([$id]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
