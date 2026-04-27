<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ClienteDireccionModel
{
    public static function byClienteId(int $clienteId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT * FROM cliente_direcciones WHERE cliente_id = ? AND activo = 1 ORDER BY principal DESC, id DESC'
        );
        $stmt->execute([$clienteId]);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM cliente_direcciones WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByTelefono(string $telefono): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT d.*, c.nombre AS cliente_nombre
             FROM cliente_direcciones d
             JOIN clientes c ON c.id = d.cliente_id
             WHERE d.telefono = ? AND d.activo = 1 AND c.activo = 1
             ORDER BY d.principal DESC, d.id DESC'
        );
        $stmt->execute([$telefono]);
        return $stmt->fetchAll();
    }

    public static function create(int $clienteId, string $direccion, ?string $alias, ?string $telefono, ?string $referencias, bool $principal): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO cliente_direcciones (cliente_id, alias, telefono, direccion, referencias, principal)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $clienteId,
            $alias,
            $telefono,
            $direccion,
            $referencias,
            $principal ? 1 : 0,
        ]);
        return (int) $db->lastInsertId();
    }

    public static function setPrincipal(int $clienteId, int $direccionId): void
    {
        $db = Database::getInstance();
        $db->prepare('UPDATE cliente_direcciones SET principal = 0 WHERE cliente_id = ?')->execute([$clienteId]);
        $db->prepare('UPDATE cliente_direcciones SET principal = 1 WHERE id = ? AND cliente_id = ?')->execute([$direccionId, $clienteId]);
    }

    public static function update(int $id, array $fields): bool
    {
        $allowed = ['alias', 'telefono', 'direccion', 'referencias', 'activo'];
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
        $stmt = $db->prepare('UPDATE cliente_direcciones SET ' . implode(', ', $sets) . ' WHERE id = ?');
        return $stmt->execute($values);
    }
}
