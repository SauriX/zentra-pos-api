<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class RecetaModel
{
    public static function byProducto(int $productoId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT pi.producto_id, pi.ingrediente_id, pi.cantidad_requerida, pi.factor_consumo,
                    i.nombre AS ingrediente_nombre, i.unidad, i.usa_unidad, i.unidad_uso, i.factor_unidad
             FROM producto_ingredientes pi
             JOIN ingredientes i ON i.id = pi.ingrediente_id
             WHERE pi.producto_id = ?
             ORDER BY i.nombre'
        );
        $stmt->execute([$productoId]);
        return $stmt->fetchAll();
    }

    public static function syncProductoReceta(int $productoId, array $items): void
    {
        $db = Database::getInstance();
        $db->prepare('DELETE FROM producto_ingredientes WHERE producto_id = ?')->execute([$productoId]);

        if ($items === []) {
            return;
        }

        $stmt = $db->prepare(
            'INSERT INTO producto_ingredientes (producto_id, ingrediente_id, cantidad_requerida, factor_consumo)
             VALUES (?, ?, ?, ?)'
        );

        foreach ($items as $item) {
            $ingrediente = IngredienteModel::findById((int) $item['ingrediente_id']);
            $factorConsumo = 1.0;
            if ($ingrediente !== null && (int) ($ingrediente['usa_unidad'] ?? 0) === 1) {
                $factorConsumo = (float) ($ingrediente['factor_unidad'] ?? 1.0);
            }

            $stmt->execute([
                $productoId,
                (int) $item['ingrediente_id'],
                (float) $item['cantidad_requerida'],
                $factorConsumo,
            ]);
        }
    }
}
