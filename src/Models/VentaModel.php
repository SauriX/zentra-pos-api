<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class VentaModel
{
    public static function all(array $filters = []): array
    {
        $db     = Database::getInstance();
        $where  = [];
        $params = [];

        if (!empty($filters['estado'])) {
            $where[]  = 'v.estado = ?';
            $params[] = $filters['estado'];
        }

        if (!empty($filters['fecha_desde'])) {
            $where[]  = 'DATE(v.fecha_hora) >= ?';
            $params[] = $filters['fecha_desde'];
        }

        if (!empty($filters['fecha_hasta'])) {
            $where[]  = 'DATE(v.fecha_hora) <= ?';
            $params[] = $filters['fecha_hasta'];
        }

        if (!empty($filters['usuario_id'])) {
            $where[]  = 'v.usuario_id = ?';
            $params[] = (int) $filters['usuario_id'];
        }

        if (!empty($filters['origen'])) {
            $where[]  = 'v.origen = ?';
            $params[] = $filters['origen'];
        }

        if (!empty($filters['mesa_codigo'])) {
            $where[]  = 'v.mesa_codigo = ?';
            $params[] = strtoupper((string) $filters['mesa_codigo']);
        }

        $sql = 'SELECT v.*, u.nombre AS usuario_nombre,
                   COALESCE(c.nombre, NULL) AS cliente_nombre,
                   d.direccion AS direccion_entrega,
                   d.telefono AS telefono_entrega
                FROM ventas v
                JOIN users u ON u.id = v.usuario_id
            LEFT JOIN clientes c ON c.id = v.cliente_id
            LEFT JOIN cliente_direcciones d ON d.id = v.direccion_entrega_id';

        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY v.fecha_hora DESC';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT v.*, u.nombre AS usuario_nombre,
                COALESCE(c.nombre, NULL) AS cliente_nombre,
                d.direccion AS direccion_entrega,
                d.telefono AS telefono_entrega
             FROM ventas v
             JOIN users u ON u.id = v.usuario_id
             LEFT JOIN clientes c ON c.id = v.cliente_id
             LEFT JOIN cliente_direcciones d ON d.id = v.direccion_entrega_id
             WHERE v.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function getDetalle(int $ventaId): array
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT vd.*, p.nombre AS producto_nombre
             FROM venta_detalle vd
             JOIN productos p ON p.id = vd.producto_id
             WHERE vd.venta_id = ?
             ORDER BY vd.id'
        );
        $stmt->execute([$ventaId]);
        return $stmt->fetchAll();
    }

    public static function create(
        int $usuarioId,
        ?int $clienteId = null,
        string $origen = 'barra',
        string $mesaCodigo = 'BARRA',
        ?int $direccionEntregaId = null,
        ?string $observaciones = null
    ): int
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO ventas (usuario_id, cliente_id, estado, total, origen, mesa_codigo, direccion_entrega_id, observaciones)
             VALUES (?, ?, "abierta", 0.00, ?, ?, ?, ?)'
        );
        $stmt->execute([$usuarioId, $clienteId, $origen, $mesaCodigo, $direccionEntregaId, $observaciones]);
        return (int) $db->lastInsertId();
    }

    public static function addDetalle(
        int $ventaId,
        int $productoId,
        float $cantidad,
        float $precioUnitario,
        ?string $nota = null,
        ?int $detallePadreId = null,
        bool $esDesglosePaquete = false
    ): int
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO venta_detalle (venta_id, producto_id, cantidad, precio_unitario, nota, detalle_padre_id, es_desglose_paquete)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $ventaId,
            $productoId,
            $cantidad,
            $precioUnitario,
            $nota,
            $detallePadreId,
            $esDesglosePaquete ? 1 : 0,
        ]);
        return (int) $db->lastInsertId();
    }

    public static function addDetalleIngredienteAjuste(
        int $ventaDetalleId,
        int $ingredienteId,
        string $accion,
        float $cantidad
    ): int {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'INSERT INTO venta_detalle_ingrediente_ajustes (venta_detalle_id, ingrediente_id, accion, cantidad)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$ventaDetalleId, $ingredienteId, $accion, $cantidad]);

        return (int) $db->lastInsertId();
    }

    public static function removeDetalle(int $detalleId, int $ventaId): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('DELETE FROM venta_detalle WHERE id = ? AND venta_id = ?');
        return $stmt->execute([$detalleId, $ventaId]);
    }

    public static function recalcularTotal(int $ventaId): void
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare(
            'UPDATE ventas
             SET total = GREATEST(
                 (
                   SELECT COALESCE(SUM(subtotal), 0.00)
                   FROM venta_detalle
                   WHERE venta_id = ?
                 ) - COALESCE(descuento_monto, 0.00),
                 0.00
             )
             WHERE id = ?'
        );
        $stmt->execute([$ventaId, $ventaId]);
    }

    public static function subtotalBruto(int $ventaId): float
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT COALESCE(SUM(subtotal), 0.00) FROM venta_detalle WHERE venta_id = ?');
        $stmt->execute([$ventaId]);
        return (float) $stmt->fetchColumn();
    }

    public static function aplicarPromocion(
        int $ventaId,
        string $descuentoTipo,
        ?int $descuentoId,
        ?int $cuponId,
        string $descripcion,
        float $descuentoMonto
    ): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'UPDATE ventas
             SET descuento_tipo = ?,
                 descuento_id = ?,
                 cupon_id = ?,
                 descuento_descripcion = ?,
                 descuento_monto = ?
             WHERE id = ?'
        );

        return $stmt->execute([
            $descuentoTipo,
            $descuentoId,
            $cuponId,
            $descripcion,
            $descuentoMonto,
            $ventaId,
        ]);
    }

    public static function limpiarPromocion(int $ventaId): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "UPDATE ventas
             SET descuento_tipo = 'ninguno',
                 descuento_id = NULL,
                 cupon_id = NULL,
                 descuento_descripcion = NULL,
                 descuento_monto = 0.00
             WHERE id = ?"
        );

        return $stmt->execute([$ventaId]);
    }

    public static function cancelar(int $id): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('UPDATE ventas SET estado = "cancelada" WHERE id = ? AND estado = "abierta"');
        return $stmt->execute([$id]) && $stmt->rowCount() > 0;
    }

    public static function marcarPagada(int $id): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('UPDATE ventas SET estado = "pagada" WHERE id = ?');
        return $stmt->execute([$id]);
    }

    public static function updateClienteId(int $id, ?int $clienteId): bool
    {
        $db   = Database::getInstance();
        $stmt = $db->prepare('UPDATE ventas SET cliente_id = ? WHERE id = ?');
        return $stmt->execute([$clienteId, $id]);
    }

    public static function updateOperacion(int $id, string $origen, string $mesaCodigo, ?int $direccionEntregaId, ?string $observaciones): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'UPDATE ventas
             SET origen = ?, mesa_codigo = ?, direccion_entrega_id = ?, observaciones = ?
             WHERE id = ?'
        );

        return $stmt->execute([$origen, $mesaCodigo, $direccionEntregaId, $observaciones, $id]);
    }

    public static function updateMesaCodigo(int $id, string $mesaCodigo): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('UPDATE ventas SET mesa_codigo = ? WHERE id = ?');
        return $stmt->execute([$mesaCodigo, $id]);
    }

    public static function reabrir(int $id): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare('UPDATE ventas SET estado = "abierta" WHERE id = ? AND estado = "pagada"');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public static function getDetalleComanda(int $ventaId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT
                vd.id,
                vd.venta_id,
                vd.producto_id,
                vd.cantidad,
                vd.precio_unitario,
                vd.nota,
                vd.detalle_padre_id,
                vd.es_desglose_paquete,
                p.nombre AS producto_nombre,
                p.tipo AS producto_tipo,
                c.id AS categoria_id,
                c.nombre AS categoria_nombre,
                c.area_preparacion,
                c.usa_impresora_default,
                c.impresora_nombre,
                vd_padre.producto_id AS paquete_id,
                p_padre.nombre AS paquete_nombre,
                vd_padre.nota AS paquete_nota
             FROM venta_detalle vd
             JOIN productos p ON p.id = vd.producto_id
             JOIN categorias c ON c.id = p.categoria_id
             LEFT JOIN venta_detalle vd_padre ON vd_padre.id = vd.detalle_padre_id
             LEFT JOIN productos p_padre ON p_padre.id = vd_padre.producto_id
             WHERE vd.venta_id = ?
               AND (p.tipo <> "paquete" OR vd.es_desglose_paquete = 1)
             ORDER BY vd.id'
        );
        $stmt->execute([$ventaId]);
        return $stmt->fetchAll();
    }

    public static function getAjustesByDetalleIds(array $detalleIds): array
    {
        if ($detalleIds === []) {
            return [];
        }

        $db = Database::getInstance();
        $placeholders = implode(',', array_fill(0, count($detalleIds), '?'));
        $stmt = $db->prepare(
            "SELECT
                a.venta_detalle_id,
                a.ingrediente_id,
                a.accion,
                a.cantidad,
                i.nombre AS ingrediente_nombre,
                i.unidad,
                i.unidad_uso,
                i.usa_unidad
             FROM venta_detalle_ingrediente_ajustes a
             JOIN ingredientes i ON i.id = a.ingrediente_id
             WHERE a.venta_detalle_id IN ($placeholders)
             ORDER BY a.id"
        );
        $stmt->execute($detalleIds);
        return $stmt->fetchAll();
    }
}
