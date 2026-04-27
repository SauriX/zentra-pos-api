<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class MesaModel
{
    public static function all(?bool $soloActivas = true): array
    {
        $db = Database::getInstance();
        $sql = 'SELECT * FROM mesas';
        $params = [];

        if ($soloActivas) {
            $sql .= ' WHERE activo = 1';
        }

        $sql .= ' ORDER BY codigo';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findByCodigo(string $codigo): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM mesas WHERE codigo = ?');
        $stmt->execute([$codigo]);
        return $stmt->fetch() ?: null;
    }

    public static function create(string $codigo, ?string $descripcion): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('INSERT INTO mesas (codigo, descripcion) VALUES (?, ?)');
        $stmt->execute([$codigo, $descripcion]);
        return (int) $db->lastInsertId();
    }

    public static function asegurarBarra(): void
    {
        $db = Database::getInstance();
        $db->prepare(
            "INSERT INTO mesas (codigo, descripcion, estado, activo)
             VALUES ('BARRA', 'Barra principal', 'cerrada', 1)
             ON DUPLICATE KEY UPDATE activo = 1"
        )->execute();
    }

    public static function update(string $codigo, array $fields): bool
    {
        $allowed = ['descripcion', 'estado', 'activo', 'venta_abierta_id'];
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

        $values[] = $codigo;
        $db = Database::getInstance();
        $stmt = $db->prepare('UPDATE mesas SET ' . implode(', ', $sets) . ' WHERE codigo = ?');
        return $stmt->execute($values);
    }

    public static function abrirPorCodigo(string $codigo, int $ventaId): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "UPDATE mesas
             SET estado = 'abierta', venta_abierta_id = ?
             WHERE codigo = ? AND activo = 1 AND estado <> 'abierta' AND venta_abierta_id IS NULL"
        );
        $stmt->execute([$ventaId, $codigo]);
        return $stmt->rowCount() > 0;
    }

    public static function cerrarPorCodigo(string $codigo): void
    {
        $db = Database::getInstance();
        $db->prepare("UPDATE mesas SET estado = 'cerrada', venta_abierta_id = NULL WHERE codigo = ?")
           ->execute([$codigo]);
    }

    public static function marcarPagadaPorCodigo(string $codigo): void
    {
        $db = Database::getInstance();
        $db->prepare("UPDATE mesas SET estado = 'pagada', venta_abierta_id = NULL WHERE codigo = ?")
           ->execute([$codigo]);
    }
}
