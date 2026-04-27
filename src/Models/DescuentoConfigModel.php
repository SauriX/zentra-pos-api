<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class DescuentoConfigModel
{
    public static function all(?bool $activo = null): array
    {
        $db = Database::getInstance();
        $sql = 'SELECT * FROM descuentos_config';
        $params = [];

        if ($activo !== null) {
            $sql .= ' WHERE activo = ?';
            $params[] = $activo ? 1 : 0;
        }

        $sql .= ' ORDER BY nombre';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM descuentos_config WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(string $nombre, string $tipo, float $valor, ?float $montoMaximo, bool $activo): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO descuentos_config (nombre, tipo, valor, monto_maximo, activo)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$nombre, $tipo, $valor, $montoMaximo, $activo ? 1 : 0]);
        return (int) $db->lastInsertId();
    }

    public static function update(int $id, array $fields): bool
    {
        $allowed = ['nombre', 'tipo', 'valor', 'monto_maximo', 'activo'];
        $sets = [];
        $values = [];

        foreach ($allowed as $col) {
            if (array_key_exists($col, $fields)) {
                $sets[] = "{$col} = ?";
                $values[] = $fields[$col];
            }
        }

        if ($sets === []) {
            return false;
        }

        $values[] = $id;
        $db = Database::getInstance();
        $stmt = $db->prepare('UPDATE descuentos_config SET ' . implode(', ', $sets) . ' WHERE id = ?');

        return $stmt->execute($values);
    }
}
