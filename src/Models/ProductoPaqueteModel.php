<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ProductoPaqueteModel
{
    public static function byPaqueteId(int $productoPaqueteId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT pp.producto_paquete_id, pp.producto_componente_id, pp.cantidad,
                    p.nombre AS producto_componente_nombre, p.precio AS producto_componente_precio, p.tipo AS producto_componente_tipo
             FROM producto_paquetes pp
             JOIN productos p ON p.id = pp.producto_componente_id
             WHERE pp.producto_paquete_id = ?
             ORDER BY p.nombre'
        );
        $stmt->execute([$productoPaqueteId]);
        return $stmt->fetchAll();
    }

    public static function sync(int $productoPaqueteId, array $componentes): void
    {
        $db = Database::getInstance();
        $db->prepare('DELETE FROM producto_paquetes WHERE producto_paquete_id = ?')->execute([$productoPaqueteId]);

        if ($componentes === []) {
            return;
        }

        $stmt = $db->prepare(
            'INSERT INTO producto_paquetes (producto_paquete_id, producto_componente_id, cantidad)
             VALUES (?, ?, ?)'
        );

        foreach ($componentes as $item) {
            $stmt->execute([
                $productoPaqueteId,
                (int) $item['producto_componente_id'],
                (float) $item['cantidad'],
            ]);
        }
    }
}
