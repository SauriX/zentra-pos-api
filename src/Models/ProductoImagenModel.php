<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ProductoImagenModel
{
    public static function upsert(int $productoId, string $mimeType, ?string $filename, string $binary): void
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO producto_imagenes (producto_id, mime_type, filename, size_bytes, data)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               mime_type = VALUES(mime_type),
               filename = VALUES(filename),
               size_bytes = VALUES(size_bytes),
               data = VALUES(data)'
        );

        $stmt->bindValue(1, $productoId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $mimeType);
        $stmt->bindValue(3, $filename);
        $stmt->bindValue(4, strlen($binary), \PDO::PARAM_INT);
        $stmt->bindValue(5, $binary, \PDO::PARAM_LOB);
        $stmt->execute();
    }

    public static function findByProductoId(int $productoId): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT producto_id, mime_type, filename, size_bytes, data, updated_at
             FROM producto_imagenes
             WHERE producto_id = ?'
        );
        $stmt->execute([$productoId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function deleteByProductoId(int $productoId): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('DELETE FROM producto_imagenes WHERE producto_id = ?');
        return $stmt->execute([$productoId]);
    }
}
