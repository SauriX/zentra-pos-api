<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class CuponModel
{
    public static function all(?bool $activo = null): array
    {
        $db = Database::getInstance();
        $sql = 'SELECT * FROM cupones';
        $params = [];

        if ($activo !== null) {
            $sql .= ' WHERE activo = ?';
            $params[] = $activo ? 1 : 0;
        }

        $sql .= ' ORDER BY codigo';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM cupones WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByCodigo(string $codigo): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM cupones WHERE codigo = ?');
        $stmt->execute([strtoupper(trim($codigo))]);
        return $stmt->fetch() ?: null;
    }

    public static function create(
        string $codigo,
        ?string $descripcion,
        string $tipo,
        float $valor,
        ?int $productoIdGratis,
        float $cantidadGratis,
        ?float $montoMaximo,
        ?int $usoMaximo,
        ?string $fechaInicio,
        ?string $fechaFin,
        bool $activo
    ): int {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO cupones (codigo, descripcion, tipo, valor, producto_id_gratis, cantidad_gratis, monto_maximo, uso_maximo, fecha_inicio, fecha_fin, activo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            strtoupper(trim($codigo)),
            $descripcion,
            $tipo,
            $valor,
            $productoIdGratis,
            $cantidadGratis,
            $montoMaximo,
            $usoMaximo,
            $fechaInicio,
            $fechaFin,
            $activo ? 1 : 0,
        ]);
        return (int) $db->lastInsertId();
    }

    public static function update(int $id, array $fields): bool
    {
        $allowed = ['codigo', 'descripcion', 'tipo', 'valor', 'producto_id_gratis', 'cantidad_gratis', 'monto_maximo', 'uso_maximo', 'fecha_inicio', 'fecha_fin', 'activo'];
        $sets = [];
        $values = [];

        foreach ($allowed as $col) {
            if (array_key_exists($col, $fields)) {
                $sets[] = "{$col} = ?";
                $values[] = $col === 'codigo' ? strtoupper(trim((string) $fields[$col])) : $fields[$col];
            }
        }

        if ($sets === []) {
            return false;
        }

        $values[] = $id;
        $db = Database::getInstance();
        $stmt = $db->prepare('UPDATE cupones SET ' . implode(', ', $sets) . ' WHERE id = ?');

        return $stmt->execute($values);
    }

    public static function countUsos(int $cuponId): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT COUNT(*) FROM ventas WHERE cupon_id = ? AND estado <> 'cancelada'");
        $stmt->execute([$cuponId]);
        return (int) $stmt->fetchColumn();
    }
}
