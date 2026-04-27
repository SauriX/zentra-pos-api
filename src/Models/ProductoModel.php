<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class ProductoModel
{
    public static function all(?bool $activo = null): array
    {
        $db  = Database::getInstance();
        $sql = 'SELECT p.*, c.nombre AS categoria_nombre,
                   EXISTS(SELECT 1 FROM producto_imagenes pi WHERE pi.producto_id = p.id) AS has_imagen
                FROM productos p
                JOIN categorias c ON c.id = p.categoria_id';
        $params = [];

        if ($activo !== null) {
            $sql   .= ' WHERE p.activo = ?';
            $params[] = (int) $activo;
        }
        $sql .= ' ORDER BY c.nombre, p.nombre';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
                'SELECT p.*, c.nombre AS categoria_nombre,
                    EXISTS(SELECT 1 FROM producto_imagenes pi WHERE pi.producto_id = p.id) AS has_imagen
             FROM productos p
             JOIN categorias c ON c.id = p.categoria_id
             WHERE p.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(int $categoriaId, string $nombre, float $precio): int
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO productos (categoria_id, nombre, precio, tipo) VALUES (?, ?, ?, ? )'
        );
        $stmt->execute([$categoriaId, $nombre, $precio, 'producto']);
        return (int) $db->lastInsertId();
    }

    public static function createWithTipo(
        int $categoriaId,
        string $nombre,
        float $precio,
        string $tipo,
        bool $inventariable = false,
        ?string $unidadStock = null,
        float $stockActual = 0.0,
        float $stockMinimo = 0.0
    ): int
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO productos (categoria_id, nombre, precio, tipo, inventariable, unidad_stock, stock_actual, stock_minimo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $categoriaId,
            $nombre,
            $precio,
            $tipo,
            $inventariable ? 1 : 0,
            $unidadStock,
            $stockActual,
            $stockMinimo,
        ]);
        return (int) $db->lastInsertId();
    }

    public static function update(int $id, array $fields): bool
    {
        $db      = Database::getInstance();
        $allowed = ['categoria_id', 'nombre', 'precio', 'tipo', 'inventariable', 'unidad_stock', 'stock_actual', 'stock_minimo', 'activo'];
        $sets    = [];
        $values  = [];

        foreach ($allowed as $col) {
            if (array_key_exists($col, $fields)) {
                $sets[]   = "{$col} = ?";
                $values[] = $fields[$col];
            }
        }

        if (empty($sets)) {
            return false;
        }

        $values[] = $id;
        $stmt = $db->prepare('UPDATE productos SET ' . implode(', ', $sets) . ' WHERE id = ?');
        return $stmt->execute($values);
    }

    public static function delete(int $id): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('DELETE FROM productos WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public static function toggleActivo(int $id): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('UPDATE productos SET activo = NOT activo WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public static function validarStockInventariableParaVenta(int $ventaId): ?string
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT p.id, p.nombre, p.stock_actual, t.total_requerido
             FROM (
               SELECT vd.producto_id, SUM(vd.cantidad) AS total_requerido
               FROM venta_detalle vd
               WHERE vd.venta_id = ?
               GROUP BY vd.producto_id
             ) t
             JOIN productos p ON p.id = t.producto_id
             WHERE p.inventariable = 1
               AND p.stock_actual < t.total_requerido
             LIMIT 1"
        );
        $stmt->execute([$ventaId]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        return sprintf(
            'Stock insuficiente para %s (disponible: %s, requerido: %s)',
            (string) $row['nombre'],
            (string) $row['stock_actual'],
            (string) $row['total_requerido']
        );
    }

    public static function descontarStockInventariablePorVenta(int $ventaId): void
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "UPDATE productos p
             JOIN (
               SELECT vd.producto_id, SUM(vd.cantidad) AS total_requerido
               FROM venta_detalle vd
               WHERE vd.venta_id = ?
               GROUP BY vd.producto_id
             ) t ON t.producto_id = p.id
             SET p.stock_actual = p.stock_actual - t.total_requerido
             WHERE p.inventariable = 1"
        );
        $stmt->execute([$ventaId]);
    }
}
