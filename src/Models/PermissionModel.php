<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class PermissionModel
{
    public static function all(): array
    {
        $db = Database::getInstance();
        return $db->query('SELECT * FROM permissions ORDER BY key')->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM permissions WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
