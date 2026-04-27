<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class RoleModel
{
    public static function all(): array
    {
        $db = Database::getInstance();
        return $db->query('SELECT * FROM roles ORDER BY nombre')->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM roles WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByName(string $nombre): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM roles WHERE nombre = ?');
        $stmt->execute([$nombre]);
        return $stmt->fetch() ?: null;
    }

    public static function create(string $nombre): int
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('INSERT INTO roles (nombre) VALUES (?)');
        $stmt->execute([$nombre]);
        return (int) $db->lastInsertId();
    }

    public static function getPermissions(int $roleId): array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT p.* FROM role_permissions rp
             JOIN permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = ?
             ORDER BY p.key'
        );
        $stmt->execute([$roleId]);
        return $stmt->fetchAll();
    }

    public static function syncPermissions(int $roleId, array $permissionIds): void
    {
        $db = Database::getInstance();
        $db->prepare('DELETE FROM role_permissions WHERE role_id = ?')->execute([$roleId]);

        if (empty($permissionIds)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($permissionIds), '(?, ?)'));
        $values       = [];
        foreach ($permissionIds as $pid) {
            $values[] = $roleId;
            $values[] = (int) $pid;
        }

        $db->prepare("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES {$placeholders}")
           ->execute($values);
    }
}
