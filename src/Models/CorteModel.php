<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class CorteModel
{
    public static function all(): array
    {
        $db   = Database::getInstance();
        $stmt = $db->query(
            'SELECT c.*, u.nombre AS usuario_nombre
             FROM cortes_caja c
             JOIN users u ON u.id = c.usuario_id
             ORDER BY c.created_at DESC'
        );
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT c.*, u.nombre AS usuario_nombre
             FROM cortes_caja c
             JOIN users u ON u.id = c.usuario_id
             WHERE c.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function getAbierto(): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->query(
            "SELECT * FROM cortes_caja WHERE estado = 'abierto' LIMIT 1"
        );
        return $stmt->fetch() ?: null;
    }

    public static function create(int $usuarioId, float $fondoInicial): int
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            "INSERT INTO cortes_caja (usuario_id, fondo_inicial, estado) VALUES (?, ?, 'abierto')"
        );
        $stmt->execute([$usuarioId, $fondoInicial]);
        return (int) $db->lastInsertId();
    }

    public static function cerrar(int $id, array $data): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            "UPDATE cortes_caja
             SET estado                  = 'cerrado',
                 fecha_cierre            = NOW(),
                 total_ventas            = ?,
                 total_pagos_efectivo    = ?,
                 total_pagos_tarjeta     = ?,
                 total_pagos_transferencia = ?,
                 total_gastos            = ?,
                 efectivo_contado        = ?,
                 diferencia              = ?,
                 observaciones           = ?
             WHERE id = ? AND estado = 'abierto'"
        );
        return $stmt->execute([
            $data['total_ventas'],
            $data['total_pagos_efectivo'],
            $data['total_pagos_tarjeta'],
            $data['total_pagos_transferencia'],
            $data['total_gastos'],
            $data['efectivo_contado'] ?? null,
            $data['diferencia']       ?? null,
            $data['observaciones']    ?? null,
            $id,
        ]) && $stmt->rowCount() > 0;
    }

    public static function calcularTotales(int $id): array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN v.estado = 'pagada' THEN v.total ELSE 0 END), 0.00) AS total_ventas,
                COALESCE(SUM(CASE WHEN p.tipo = 'efectivo' THEN p.monto ELSE 0 END), 0.00) AS total_efectivo,
                COALESCE(SUM(CASE WHEN p.tipo = 'tarjeta' THEN p.monto ELSE 0 END), 0.00) AS total_tarjeta,
                COALESCE(SUM(CASE WHEN p.tipo = 'transferencia' THEN p.monto ELSE 0 END), 0.00) AS total_transferencia
             FROM ventas v
             LEFT JOIN pagos p ON p.venta_id = v.id
             WHERE v.estado = 'pagada'
               AND DATE(v.fecha_hora) >= (SELECT DATE(fecha_apertura) FROM cortes_caja WHERE id = ?)"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: [];
    }
}
