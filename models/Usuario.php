<?php
class Usuario
{
    public function __construct(private PDO $pdo) {}

    public function porCorreo(string $correo): ?array
    {
        $s = $this->pdo->prepare('SELECT * FROM usuario WHERE correo = ?');
        $s->execute([$correo]);
        return $s->fetch() ?: null;
    }

    public function porId(int $id): ?array
    {
        $s = $this->pdo->prepare('SELECT * FROM usuario WHERE id_usuario = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function idEmpresa(int $idUsuario): ?int
    {
        $s = $this->pdo->prepare('SELECT id_empresa FROM empresa WHERE id_usuario = ? ORDER BY id_empresa LIMIT 1');
        $s->execute([$idUsuario]);
        $v = $s->fetchColumn();
        return $v === false ? null : (int)$v;
    }

    public function listar(?string $rol = null): array
    {
        $sql = 'SELECT u.id_usuario AS id, u.nombre, u.correo, u.telefono, u.rol, u.estado, e.nombre_empresa AS empresa
                FROM usuario u LEFT JOIN empresa e ON e.id_usuario = u.id_usuario';
        $p = [];
        if ($rol) {
            $sql .= ' WHERE u.rol = ?';
            $p[] = $rol;
        }
        $s = $this->pdo->prepare($sql . ' ORDER BY u.id_usuario');
        $s->execute($p);
        return array_map(function ($r) {
            $r['id'] = (int)$r['id'];
            $r['estado'] = (int)$r['estado'];
            return $r;
        }, $s->fetchAll());
    }

    public function crear(array $d): int
    {
        $s = $this->pdo->prepare('INSERT INTO usuario (nombre, correo, contrasena, telefono, rol, estado) VALUES (?, ?, ?, ?, ?, ?)');
        $s->execute([
            $d['nombre'], $d['correo'], password_hash($d['contrasena'], PASSWORD_DEFAULT),
            $d['telefono'] ?? null, $d['rol'] ?? 'Cliente', $d['estado'] ?? 1
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function actualizar(int $id, array $d): void
    {
        $cols = [];
        $vals = [];
        foreach (['nombre', 'correo', 'telefono', 'rol', 'estado'] as $k) {
            if (array_key_exists($k, $d)) {
                $cols[] = "$k = ?";
                $vals[] = $d[$k];
            }
        }
        if (!empty($d['contrasena'])) {
            $cols[] = 'contrasena = ?';
            $vals[] = password_hash($d['contrasena'], PASSWORD_DEFAULT);
        }
        if (!$cols) {
            return;
        }
        $vals[] = $id;
        $this->pdo->prepare('UPDATE usuario SET ' . implode(', ', $cols) . ' WHERE id_usuario = ?')->execute($vals);
    }

    public function actualizarHash(int $id, string $contrasena): void
    {
        $this->pdo->prepare('UPDATE usuario SET contrasena = ? WHERE id_usuario = ?')
            ->execute([password_hash($contrasena, PASSWORD_DEFAULT), $id]);
    }

    public function eliminar(int $id): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('DELETE FROM detalle_comparacion WHERE id_comparacion IN (SELECT id_comparacion FROM comparacion WHERE id_usuario = ?)')->execute([$id]);
            foreach (['comparacion', 'calificacion', 'reporte', 'historial_actividad'] as $t) {
                $this->pdo->prepare("DELETE FROM $t WHERE id_usuario = ?")->execute([$id]);
            }
            $this->pdo->prepare('DELETE FROM usuario WHERE id_usuario = ?')->execute([$id]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
