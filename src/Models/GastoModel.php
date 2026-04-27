<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class GastoModel
{
    public static function all(array $filters = []): array
    {
        $db     = Database::getInstance();
        $where  = [];
        $params = [];

        if (!empty($filters['corte_caja_id'])) {
            $where[]  = 'g.corte_caja_id = ?';
            $params[] = (int) $filters['corte_caja_id'];
        }

        if (!empty($filters['fecha_desde'])) {
            $where[]  = 'DATE(g.created_at) >= ?';
            $params[] = $filters['fecha_desde'];
        }

        if (!empty($filters['fecha_hasta'])) {
            $where[]  = 'DATE(g.created_at) <= ?';
            $params[] = $filters['fecha_hasta'];
        }

        $sql = 'SELECT g.*, u.nombre AS usuario_nombre
                FROM gastos g
                JOIN users u ON u.id = g.usuario_id';

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY g.created_at DESC';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM gastos WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(int $usuarioId, string $concepto, float $monto, ?int $corteCajaId): int
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO gastos (usuario_id, concepto, monto, corte_caja_id) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$usuarioId, $concepto, $monto, $corteCajaId]);
        return (int) $db->lastInsertId();
    }

    public static function delete(int $id): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('DELETE FROM gastos WHERE id = ?');
        return $stmt->execute([$id]) && $stmt->rowCount() > 0;
    }

    public static function totalByCorte(int $corteCajaId): float
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT COALESCE(SUM(monto), 0.00) FROM gastos WHERE corte_caja_id = ?'
        );
        $stmt->execute([$corteCajaId]);
        return (float) $stmt->fetchColumn();
    }
}
