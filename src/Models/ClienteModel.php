<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ClienteModel
{
    public static function all(?bool $activo = null): array
    {
        $db     = Database::getInstance();
        $sql    = 'SELECT * FROM clientes';
        $params = [];

        if ($activo !== null) {
            $sql   .= ' WHERE activo = ?';
            $params[] = (int) $activo;
        }
        $sql .= ' ORDER BY nombre';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM clientes WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO clientes (nombre, telefono, email, direccion) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['nombre'],
            $data['telefono'] ?? null,
            $data['email']    ?? null,
            $data['direccion'] ?? null,
        ]);
        return (int) $db->lastInsertId();
    }

    public static function update(int $id, array $fields): bool
    {
        $db      = Database::getInstance();
        $allowed = ['nombre', 'telefono', 'email', 'direccion', 'activo'];
        $sets    = [];
        $values  = [];

        foreach ($allowed as $col) {
            if (array_key_exists($col, $fields)) {
                $sets[]   = "{$col} = ?";
                $values[] = $fields[$col];
            }
        }

        if (empty($sets)) {
            return false;
        }

        $values[] = $id;
        $stmt = $db->prepare('UPDATE clientes SET ' . implode(', ', $sets) . ' WHERE id = ?');
        return $stmt->execute($values);
    }

    public static function toggleActivo(int $id): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('UPDATE clientes SET activo = NOT activo WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
