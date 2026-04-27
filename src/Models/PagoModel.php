<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class PagoModel
{
    public static function byVenta(int $ventaId): array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT * FROM pagos WHERE venta_id = ? ORDER BY created_at'
        );
        $stmt->execute([$ventaId]);
        return $stmt->fetchAll();
    }

    public static function create(
        int $ventaId,
        string $tipo,
        float $monto,
        ?float $montoRecibido,
        ?string $referencia
    ): int {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO pagos (venta_id, tipo, monto, monto_recibido, referencia)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$ventaId, $tipo, $monto, $montoRecibido, $referencia]);
        return (int) $db->lastInsertId();
    }

    public static function totalPagado(int $ventaId): float
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT COALESCE(SUM(monto), 0.00) FROM pagos WHERE venta_id = ?');
        $stmt->execute([$ventaId]);
        return (float) $stmt->fetchColumn();
    }

    public static function resumen(int $ventaId): array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM vw_ventas_pago_resumen WHERE venta_id = ?');
        $stmt->execute([$ventaId]);
        return $stmt->fetch() ?: [];
    }
}
