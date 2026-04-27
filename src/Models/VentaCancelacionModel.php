<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class VentaCancelacionModel
{
    public static function create(int $ventaId, int $usuarioId, ?string $motivo): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO ventas_cancelaciones (venta_id, usuario_id, motivo)
             VALUES (?, ?, ?)'
        );
        $stmt->execute([$ventaId, $usuarioId, $motivo]);

        return (int) $db->lastInsertId();
    }

    public static function lastByVentaId(int $ventaId): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT vc.*, u.nombre AS usuario_nombre
             FROM ventas_cancelaciones vc
             JOIN users u ON u.id = vc.usuario_id
             WHERE vc.venta_id = ?
             ORDER BY vc.created_at DESC, vc.id DESC
             LIMIT 1'
        );
        $stmt->execute([$ventaId]);

        return $stmt->fetch() ?: null;
    }
}
