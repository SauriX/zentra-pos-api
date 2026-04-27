<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class UserModel
{
    public static function findByUsername(string $username): ?array
    {
        $db  = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT u.*, GROUP_CONCAT(p.key SEPARATOR ",") AS permissions_csv
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN role_permissions rp ON rp.role_id = ur.role_id
             LEFT JOIN permissions p ON p.id = rp.permission_id
             WHERE u.username = ? AND u.activo = 1
             GROUP BY u.id'
        );
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT u.id, u.nombre, u.username, u.activo, u.ultimo_acceso_at, u.created_at, u.updated_at,
                    GROUP_CONCAT(DISTINCT r.nombre SEPARATOR ",") AS roles_csv
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id
             WHERE u.id = ?
             GROUP BY u.id'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function all(): array
    {
        $db   = Database::getInstance();
        $stmt = $db->query(
            'SELECT u.id, u.nombre, u.username, u.activo, u.ultimo_acceso_at, u.created_at, u.updated_at,
                    GROUP_CONCAT(DISTINCT r.nombre SEPARATOR ",") AS roles_csv
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id
             GROUP BY u.id
             ORDER BY u.nombre'
        );
        return $stmt->fetchAll();
    }

    public static function create(string $nombre, string $username, string $password): int
    {
        $db   = Database::getInstance();
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $db->prepare(
            'INSERT INTO users (nombre, username, password) VALUES (?, ?, ?)'
        );
        $stmt->execute([$nombre, $username, $hash]);
        return (int) $db->lastInsertId();
    }

    public static function update(int $id, array $fields): bool
    {
        $db      = Database::getInstance();
        $allowed = ['nombre', 'username', 'activo'];
        $sets    = [];
        $values  = [];

        foreach ($allowed as $col) {
            if (isset($fields[$col])) {
                $sets[]   = "{$col} = ?";
                $values[] = $fields[$col];
            }
        }

        if (empty($sets)) {
            return false;
        }

        $values[] = $id;
        $stmt = $db->prepare('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?');
        return $stmt->execute($values);
    }

    public static function updatePassword(int $id, string $password): bool
    {
        $db   = Database::getInstance();
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
        return $stmt->execute([$hash, $id]);
    }

    public static function toggleActivo(int $id): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('UPDATE users SET activo = NOT activo WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public static function updateLastAccess(int $id): void
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('UPDATE users SET ultimo_acceso_at = NOW() WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function assignRole(int $userId, int $roleId): void
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)'
        );
        $stmt->execute([$userId, $roleId]);
    }

    public static function revokeRole(int $userId, int $roleId): void
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('DELETE FROM user_roles WHERE user_id = ? AND role_id = ?');
        $stmt->execute([$userId, $roleId]);
    }

    public static function getUserPermissions(int $userId): array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT DISTINCT p.key
             FROM users u
             JOIN user_roles ur ON ur.user_id = u.id
             JOIN role_permissions rp ON rp.role_id = ur.role_id
             JOIN permissions p ON p.id = rp.permission_id
             WHERE u.id = ?'
        );
        $stmt->execute([$userId]);
        return array_column($stmt->fetchAll(), 'key');
    }
}
