<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class IngredienteModel
{
    public static function all(?bool $activo = null): array
    {
        $db     = Database::getInstance();
        $sql    = 'SELECT * FROM ingredientes';
        $params = [];

        if ($activo !== null) {
            $sql .= ' WHERE activo = ?';
            $params[] = (int) $activo;
        }

        $sql .= ' ORDER BY nombre';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM ingredientes WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(
        string $nombre,
        string $unidad,
        float $stockInicial,
        float $stockMinimo,
        bool $usaUnidad = false,
        ?string $unidadUso = null,
        float $factorUnidad = 1.0
    ): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO ingredientes (nombre, unidad, usa_unidad, unidad_uso, factor_unidad, stock_actual, stock_minimo)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $nombre,
            $unidad,
            $usaUnidad ? 1 : 0,
            $unidadUso,
            $factorUnidad,
            $stockInicial,
            $stockMinimo,
        ]);

        return (int) $db->lastInsertId();
    }

    public static function update(int $id, array $fields): bool
    {
        $allowed = ['nombre', 'unidad', 'usa_unidad', 'unidad_uso', 'factor_unidad', 'stock_minimo', 'activo'];
        $sets = [];
        $values = [];

        foreach ($allowed as $col) {
            if (array_key_exists($col, $fields)) {
                $sets[] = "{$col} = ?";
                $values[] = $fields[$col];
            }
        }

        if ($sets === []) {
            return false;
        }

        $values[] = $id;
        $db = Database::getInstance();
        $stmt = $db->prepare('UPDATE ingredientes SET ' . implode(', ', $sets) . ' WHERE id = ?');

        return $stmt->execute($values);
    }

    public static function toggleActivo(int $id): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('UPDATE ingredientes SET activo = NOT activo WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public static function registrarMovimiento(
        int $ingredienteId,
        string $tipo,
        float $cantidad,
        ?string $motivo,
        ?string $referenciaTipo,
        ?int $referenciaId,
        ?int $usuarioId
    ): int {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO movimientos_inventario
                (ingrediente_id, tipo, cantidad, motivo, referencia_tipo, referencia_id, usuario_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $ingredienteId,
            $tipo,
            $cantidad,
            $motivo,
            $referenciaTipo,
            $referenciaId,
            $usuarioId,
        ]);

        return (int) $db->lastInsertId();
    }

    public static function movimientos(int $ingredienteId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT m.*, u.nombre AS usuario_nombre
             FROM movimientos_inventario m
             LEFT JOIN users u ON u.id = m.usuario_id
             WHERE m.ingrediente_id = ?
             ORDER BY m.created_at DESC, m.id DESC'
        );
        $stmt->execute([$ingredienteId]);

        return $stmt->fetchAll();
    }

    public static function syncFactorConsumoEnRecetas(int $ingredienteId): void
    {
        $ingrediente = self::findById($ingredienteId);
        if ($ingrediente === null) {
            return;
        }

        $factor = (int) ($ingrediente['usa_unidad'] ?? 0) === 1
            ? (float) ($ingrediente['factor_unidad'] ?? 1.0)
            : 1.0;

        $db = Database::getInstance();
        $stmt = $db->prepare('UPDATE producto_ingredientes SET factor_consumo = ? WHERE ingrediente_id = ?');
        $stmt->execute([$factor, $ingredienteId]);
    }
}
