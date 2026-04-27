<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class CategoriaModel
{
    public static function all(bool $soloActivos = false): array
    {
        $db  = Database::getInstance();
        $sql = 'SELECT * FROM categorias';
        if ($soloActivos) {
            $sql .= ' WHERE activo = 1';
        }
        $sql .= ' ORDER BY nombre';
        return $db->query($sql)->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM categorias WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(
        string $nombre,
        string $areaPreparacion = 'general',
        bool $usaImpresoraDefault = true,
        ?string $impresoraNombre = null
    ): int
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO categorias (nombre, area_preparacion, usa_impresora_default, impresora_nombre)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$nombre, $areaPreparacion, $usaImpresoraDefault ? 1 : 0, $impresoraNombre]);
        return (int) $db->lastInsertId();
    }

    public static function update(
        int $id,
        string $nombre,
        ?string $areaPreparacion = null,
        ?bool $usaImpresoraDefault = null,
        ?string $impresoraNombre = null
    ): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'UPDATE categorias
             SET nombre = ?,
                 area_preparacion = COALESCE(?, area_preparacion),
                 usa_impresora_default = COALESCE(?, usa_impresora_default),
                 impresora_nombre = COALESCE(?, impresora_nombre)
             WHERE id = ?'
        );

        return $stmt->execute([
            $nombre,
            $areaPreparacion,
            $usaImpresoraDefault === null ? null : ($usaImpresoraDefault ? 1 : 0),
            $impresoraNombre,
            $id,
        ]);
    }

    public static function allWithPrintConfig(bool $soloActivos = false): array
    {
        $db = Database::getInstance();
        $sql = 'SELECT id, nombre, area_preparacion, usa_impresora_default, impresora_nombre, activo
                FROM categorias';

        if ($soloActivos) {
            $sql .= ' WHERE activo = 1';
        }

        $sql .= ' ORDER BY nombre';
        return $db->query($sql)->fetchAll();
    }

    public static function updatePrintConfig(int $id, string $areaPreparacion, bool $usaDefault, ?string $impresoraNombre): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'UPDATE categorias
             SET area_preparacion = ?,
                 usa_impresora_default = ?,
                 impresora_nombre = ?
             WHERE id = ?'
        );

        return $stmt->execute([
            $areaPreparacion,
            $usaDefault ? 1 : 0,
            $usaDefault ? null : $impresoraNombre,
            $id,
        ]);
    }

    public static function toggleActivo(int $id): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('UPDATE categorias SET activo = NOT activo WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
