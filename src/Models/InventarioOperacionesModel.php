<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Logger;
use PDO;
use Throwable;

final class InventarioOperacionesModel
{
    public static function dotaciones(): array
    {
        $db = Database::getInstance();
        $stmt = $db->query(
            'SELECT d.*, u.nombre AS usuario_nombre, ux.nombre AS eliminado_por_nombre
             FROM inventario_dotaciones d
             JOIN users u ON u.id = d.usuario_id
             LEFT JOIN users ux ON ux.id = d.eliminado_por
             ORDER BY d.created_at DESC, d.id DESC'
        );

        return $stmt->fetchAll();
    }

    public static function mermas(): array
    {
        $db = Database::getInstance();
        $stmt = $db->query(
            'SELECT m.*, u.nombre AS usuario_nombre, ux.nombre AS eliminado_por_nombre
             FROM inventario_mermas m
             JOIN users u ON u.id = m.usuario_id
             LEFT JOIN users ux ON ux.id = m.eliminado_por
             ORDER BY m.created_at DESC, m.id DESC'
        );

        return $stmt->fetchAll();
    }

    public static function findDotacionById(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM inventario_dotaciones WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findMermaById(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT * FROM inventario_mermas WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function detalleDotacion(int $id): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT dd.*, i.nombre AS ingrediente_nombre, i.unidad, i.unidad_uso, i.usa_unidad, i.factor_unidad
             FROM inventario_dotaciones_detalle dd
             JOIN ingredientes i ON i.id = dd.ingrediente_id
             WHERE dd.dotacion_id = ?
             ORDER BY dd.id'
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    public static function detalleMerma(int $id): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT md.*, i.nombre AS ingrediente_nombre, i.unidad, i.unidad_uso, i.usa_unidad, i.factor_unidad
             FROM inventario_mermas_detalle md
             JOIN ingredientes i ON i.id = md.ingrediente_id
             WHERE md.merma_id = ?
             ORDER BY md.id'
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    public static function crearDotacion(int $usuarioId, ?string $observaciones, array $detalles): array
    {
        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare(
                'INSERT INTO inventario_dotaciones (usuario_id, observaciones)
                 VALUES (?, ?)'
            );
            $stmt->execute([$usuarioId, $observaciones]);
            $dotacionId = (int) $db->lastInsertId();

            self::insertarDetalleDotacion($db, $dotacionId, $detalles, $usuarioId);

            $db->commit();

            Logger::audit('inventario.dotaciones.crear', [
                'dotacion_id' => $dotacionId,
                'usuario_id' => $usuarioId,
                'items' => count($detalles),
            ]);

            return ['success' => true, 'id' => $dotacionId];
        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public static function crearMerma(int $usuarioId, ?string $observaciones, array $detalles): array
    {
        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $stmt = $db->prepare(
                'INSERT INTO inventario_mermas (usuario_id, observaciones)
                 VALUES (?, ?)'
            );
            $stmt->execute([$usuarioId, $observaciones]);
            $mermaId = (int) $db->lastInsertId();

            self::insertarDetalleMerma($db, $mermaId, $detalles, $usuarioId);

            $db->commit();

            Logger::audit('inventario.mermas.crear', [
                'merma_id' => $mermaId,
                'usuario_id' => $usuarioId,
                'items' => count($detalles),
            ]);

            return ['success' => true, 'id' => $mermaId];
        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public static function eliminarDotacion(int $id, int $usuarioId, string $motivo): array
    {
        $doc = self::findDotacionById($id);
        if ($doc === null) {
            return ['success' => false, 'message' => 'Dotacion no encontrada'];
        }

        if (($doc['estado'] ?? 'activa') !== 'activa') {
            return ['success' => false, 'message' => 'La dotacion ya estaba eliminada'];
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $detalles = self::detalleDotacion($id);

            foreach ($detalles as $detalle) {
                IngredienteModel::registrarMovimiento(
                    (int) $detalle['ingrediente_id'],
                    'salida',
                    (float) $detalle['cantidad_base'],
                    'Reversion eliminacion dotacion #' . $id . ': ' . $motivo,
                    'ajuste',
                    $id,
                    $usuarioId
                );
            }

            $stmt = $db->prepare(
                'UPDATE inventario_dotaciones
                 SET estado = "eliminada", eliminado_por = ?, eliminado_motivo = ?, eliminado_at = NOW()
                 WHERE id = ? AND estado = "activa"'
            );
            $stmt->execute([$usuarioId, $motivo, $id]);

            if ($stmt->rowCount() === 0) {
                $db->rollBack();
                return ['success' => false, 'message' => 'No se pudo eliminar la dotacion'];
            }

            $db->commit();

            Logger::audit('inventario.dotaciones.eliminar', [
                'dotacion_id' => $id,
                'usuario_id' => $usuarioId,
                'motivo' => $motivo,
            ]);

            return ['success' => true];
        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public static function eliminarMerma(int $id, int $usuarioId, string $motivo): array
    {
        $doc = self::findMermaById($id);
        if ($doc === null) {
            return ['success' => false, 'message' => 'Merma no encontrada'];
        }

        if (($doc['estado'] ?? 'activa') !== 'activa') {
            return ['success' => false, 'message' => 'La merma ya estaba eliminada'];
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $detalles = self::detalleMerma($id);

            foreach ($detalles as $detalle) {
                IngredienteModel::registrarMovimiento(
                    (int) $detalle['ingrediente_id'],
                    'entrada',
                    (float) $detalle['cantidad_base'],
                    'Reversion eliminacion merma #' . $id . ': ' . $motivo,
                    'ajuste',
                    $id,
                    $usuarioId
                );
            }

            $stmt = $db->prepare(
                'UPDATE inventario_mermas
                 SET estado = "eliminada", eliminado_por = ?, eliminado_motivo = ?, eliminado_at = NOW()
                 WHERE id = ? AND estado = "activa"'
            );
            $stmt->execute([$usuarioId, $motivo, $id]);

            if ($stmt->rowCount() === 0) {
                $db->rollBack();
                return ['success' => false, 'message' => 'No se pudo eliminar la merma'];
            }

            $db->commit();

            Logger::audit('inventario.mermas.eliminar', [
                'merma_id' => $id,
                'usuario_id' => $usuarioId,
                'motivo' => $motivo,
            ]);

            return ['success' => true];
        } catch (Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private static function insertarDetalleDotacion(PDO $db, int $dotacionId, array $detalles, int $usuarioId): void
    {
        $stmtDetalle = $db->prepare(
            'INSERT INTO inventario_dotaciones_detalle (dotacion_id, ingrediente_id, cantidad_capturada, cantidad_base)
             VALUES (?, ?, ?, ?)'
        );

        foreach ($detalles as $detalle) {
            $ingredienteId = (int) $detalle['ingrediente_id'];
            $cantidadCapturada = (float) $detalle['cantidad'];
            $cantidadBase = self::cantidadBase($ingredienteId, $cantidadCapturada);

            $stmtDetalle->execute([$dotacionId, $ingredienteId, $cantidadCapturada, $cantidadBase]);

            IngredienteModel::registrarMovimiento(
                $ingredienteId,
                'entrada',
                $cantidadBase,
                'Dotacion #' . $dotacionId,
                'ajuste',
                $dotacionId,
                $usuarioId
            );
        }
    }

    private static function insertarDetalleMerma(PDO $db, int $mermaId, array $detalles, int $usuarioId): void
    {
        $stmtDetalle = $db->prepare(
            'INSERT INTO inventario_mermas_detalle (merma_id, ingrediente_id, cantidad_capturada, cantidad_base)
             VALUES (?, ?, ?, ?)'
        );

        foreach ($detalles as $detalle) {
            $ingredienteId = (int) $detalle['ingrediente_id'];
            $cantidadCapturada = (float) $detalle['cantidad'];
            $cantidadBase = self::cantidadBase($ingredienteId, $cantidadCapturada);

            $stmtDetalle->execute([$mermaId, $ingredienteId, $cantidadCapturada, $cantidadBase]);

            IngredienteModel::registrarMovimiento(
                $ingredienteId,
                'salida',
                $cantidadBase,
                'Merma #' . $mermaId,
                'ajuste',
                $mermaId,
                $usuarioId
            );
        }
    }

    private static function cantidadBase(int $ingredienteId, float $cantidadCapturada): float
    {
        $ingrediente = IngredienteModel::findById($ingredienteId);
        if ($ingrediente === null) {
            throw new \RuntimeException('Ingrediente no encontrado: ' . $ingredienteId);
        }

        if ((int) ($ingrediente['activo'] ?? 0) !== 1) {
            throw new \RuntimeException('Ingrediente inactivo: ' . $ingredienteId);
        }

        $factor = (float) ($ingrediente['factor_unidad'] ?? 1.0);
        $usaUnidad = (int) ($ingrediente['usa_unidad'] ?? 0) === 1;

        $cantidadBase = $usaUnidad ? ($cantidadCapturada * $factor) : $cantidadCapturada;

        if ($cantidadBase <= 0) {
            throw new \RuntimeException('Cantidad invalida para ingrediente ' . $ingredienteId);
        }

        return $cantidadBase;
    }
}
