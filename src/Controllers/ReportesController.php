<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;

final class ReportesController
{
    public function ventas(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'reportes.ver');

        $fechaDesde = $request->query('fecha_desde') ?? date('Y-m-d');
        $fechaHasta = $request->query('fecha_hasta') ?? date('Y-m-d');

        $db   = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT
                DATE(v.fecha_hora) AS fecha,
                COUNT(v.id)        AS total_ventas,
                SUM(v.total)       AS monto_total,
                COALESCE(SUM(CASE WHEN p.tipo='efectivo'      THEN p.monto ELSE 0 END),0) AS efectivo,
                COALESCE(SUM(CASE WHEN p.tipo='tarjeta'       THEN p.monto ELSE 0 END),0) AS tarjeta,
                COALESCE(SUM(CASE WHEN p.tipo='transferencia' THEN p.monto ELSE 0 END),0) AS transferencia
             FROM ventas v
             LEFT JOIN pagos p ON p.venta_id = v.id
             WHERE v.estado = 'pagada'
               AND DATE(v.fecha_hora) BETWEEN ? AND ?
             GROUP BY DATE(v.fecha_hora)
             ORDER BY fecha"
        );
        $stmt->execute([$fechaDesde, $fechaHasta]);
        $resumenDiario = $stmt->fetchAll();

        // Totals
        $stmt2 = $db->prepare(
            "SELECT
                COUNT(v.id) AS total_ventas,
                COALESCE(SUM(v.total), 0)  AS monto_total,
                COALESCE(SUM(CASE WHEN p.tipo='efectivo'      THEN p.monto ELSE 0 END),0) AS efectivo,
                COALESCE(SUM(CASE WHEN p.tipo='tarjeta'       THEN p.monto ELSE 0 END),0) AS tarjeta,
                COALESCE(SUM(CASE WHEN p.tipo='transferencia' THEN p.monto ELSE 0 END),0) AS transferencia
             FROM ventas v
             LEFT JOIN pagos p ON p.venta_id = v.id
             WHERE v.estado = 'pagada'
               AND DATE(v.fecha_hora) BETWEEN ? AND ?"
        );
        $stmt2->execute([$fechaDesde, $fechaHasta]);
        $totales = $stmt2->fetch();

        // Top products
        $stmt3 = $db->prepare(
            "SELECT
                pr.id,
                pr.nombre,
                SUM(vd.cantidad) AS unidades_vendidas,
                SUM(vd.subtotal) AS monto_total
             FROM venta_detalle vd
             JOIN productos pr ON pr.id = vd.producto_id
             JOIN ventas v ON v.id = vd.venta_id
             WHERE v.estado = 'pagada'
               AND DATE(v.fecha_hora) BETWEEN ? AND ?
             GROUP BY pr.id, pr.nombre
             ORDER BY monto_total DESC
             LIMIT 10"
        );
        $stmt3->execute([$fechaDesde, $fechaHasta]);
        $topProductos = $stmt3->fetchAll();

        Response::success([
            'periodo'        => ['desde' => $fechaDesde, 'hasta' => $fechaHasta],
            'totales'        => $totales,
            'resumen_diario' => $resumenDiario,
            'top_productos'  => $topProductos,
        ]);
    }

    public function cortes(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'reportes.ver');

        $fechaDesde = $request->query('fecha_desde') ?? date('Y-m-01'); // First day of month
        $fechaHasta = $request->query('fecha_hasta') ?? date('Y-m-d');

        $db   = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT c.*, u.nombre AS usuario_nombre
             FROM cortes_caja c
             JOIN users u ON u.id = c.usuario_id
             WHERE DATE(c.created_at) BETWEEN ? AND ?
             ORDER BY c.created_at DESC"
        );
        $stmt->execute([$fechaDesde, $fechaHasta]);
        $cortes = $stmt->fetchAll();

        Response::success([
            'periodo' => ['desde' => $fechaDesde, 'hasta' => $fechaHasta],
            'cortes'  => $cortes,
        ]);
    }

    public function productos(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'reportes.ver');

        $fechaDesde = $request->query('fecha_desde') ?? date('Y-m-d');
        $fechaHasta = $request->query('fecha_hasta') ?? date('Y-m-d');

        $db   = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT
                c.nombre AS categoria,
                pr.id,
                pr.nombre AS producto,
                SUM(vd.cantidad) AS unidades,
                SUM(vd.subtotal) AS total
             FROM venta_detalle vd
             JOIN productos pr ON pr.id = vd.producto_id
             JOIN categorias c ON c.id = pr.categoria_id
             JOIN ventas v ON v.id = vd.venta_id
             WHERE v.estado = 'pagada'
               AND DATE(v.fecha_hora) BETWEEN ? AND ?
             GROUP BY pr.id, pr.nombre, c.nombre
             ORDER BY c.nombre, total DESC"
        );
        $stmt->execute([$fechaDesde, $fechaHasta]);

        Response::success([
            'periodo'   => ['desde' => $fechaDesde, 'hasta' => $fechaHasta],
            'productos' => $stmt->fetchAll(),
        ]);
    }
}
