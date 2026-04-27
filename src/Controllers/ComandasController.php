<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\CorteModel;
use App\Models\GastoModel;
use App\Models\ImpresionConfigModel;
use App\Models\PagoModel;
use App\Models\VentaModel;
use App\Models\VentaCancelacionModel;

final class ComandasController
{
    public function comandaByVenta(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.crear');

        $ventaId = (int) $request->param('id');
        $venta = VentaModel::findById($ventaId);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        $config = ImpresionConfigModel::get();
        $detalleComanda = VentaModel::getDetalleComanda($ventaId);

        $detalleIds = array_map(
            static fn (array $row): int => (int) $row['id'],
            $detalleComanda
        );

        $ajustes = VentaModel::getAjustesByDetalleIds($detalleIds);
        $ajustesByDetalle = [];

        foreach ($ajustes as $row) {
            $key = (int) $row['venta_detalle_id'];
            if (!isset($ajustesByDetalle[$key])) {
                $ajustesByDetalle[$key] = ['agregar' => [], 'quitar' => []];
            }

            $target = strtolower((string) $row['accion']) === 'quitar' ? 'quitar' : 'agregar';
            $unidad = ((int) ($row['usa_unidad'] ?? 0) === 1)
                ? (string) ($row['unidad_uso'] ?? $row['unidad'])
                : (string) ($row['unidad'] ?? '');

            $ajustesByDetalle[$key][$target][] = [
                'ingrediente_id' => (int) $row['ingrediente_id'],
                'ingrediente' => $row['ingrediente_nombre'],
                'cantidad' => (float) $row['cantidad'],
                'unidad' => $unidad,
            ];
        }

        $comandaItems = [];
        foreach ($detalleComanda as $row) {
            $detalleId = (int) $row['id'];
            $printer = $this->resolverImpresoraComanda($row, $config);
            $notaFuente = (string) ($row['nota'] ?? $row['paquete_nota'] ?? '');
            $ajuste = $ajustesByDetalle[$detalleId] ?? ['agregar' => [], 'quitar' => []];

            $comandaItems[] = [
                'detalle_id' => $detalleId,
                'producto' => (string) $row['producto_nombre'],
                'cantidad' => (float) $row['cantidad'],
                'impresora_destino' => $printer,
                'extras' => $this->extraerExtrasDesdeNota($notaFuente),
                'sin' => array_map(
                    static fn (array $a): string => (string) ($a['ingrediente'] ?? ''),
                    $ajuste['quitar']
                ),
                'agregar' => array_map(
                    static fn (array $a): string => (string) ($a['ingrediente'] ?? ''),
                    $ajuste['agregar']
                ),
                'desglose_de_paquete' => $row['paquete_nombre'] ?? null,
            ];
        }

        $itemsPorImpresoraMap = [];
        foreach ($comandaItems as $item) {
            $key = $item['impresora_destino'] ?? 'SIN_IMPRESORA';
            if (!isset($itemsPorImpresoraMap[$key])) {
                $itemsPorImpresoraMap[$key] = [];
            }
            $itemsPorImpresoraMap[$key][] = $item;
        }

        $itemsPorImpresora = [];
        foreach ($itemsPorImpresoraMap as $impresora => $itemsImp) {
            $itemsPorImpresora[] = [
                'impresora' => $impresora,
                'items' => $itemsImp,
            ];
        }

        Response::success([
            'venta' => [
                'id' => (int) $venta['id'],
                'folio' => (int) $venta['id'],
                'fecha_hora' => (string) ($venta['fecha_hora'] ?? ''),
                'origen' => (string) ($venta['origen'] ?? ''),
                'mesa_codigo' => $this->nullableString($venta['mesa_codigo'] ?? null),
                'cliente_nombre' => $venta['cliente_nombre'] ?? null,
                'estado' => (string) ($venta['estado'] ?? ''),
            ],
            'comanda' => [
                'usar_impresora_unica' => (int) ($config['usar_impresora_unica'] ?? 0) === 1,
                'items_por_impresora' => $itemsPorImpresora,
            ],
        ]);
    }

    public function cuentaByVenta(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.crear');

        $ventaId = (int) $request->param('id');
        $venta = VentaModel::findById($ventaId);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        $config = ImpresionConfigModel::get();
        $detalleVenta = VentaModel::getDetalle($ventaId);
        [$itemsCuenta, $subtotalCuenta] = $this->buildCuentaItems($detalleVenta);
        $encabezados = $this->decodeLines($config['ticket_encabezados_json'] ?? null, $config['ticket_texto_encabezado'] ?? null);
        $pies = $this->decodeLines($config['ticket_pies_json'] ?? null, $config['ticket_texto_pie'] ?? null);
        $totalVenta = (float) ($venta['total'] ?? $subtotalCuenta);

        Response::success([
            'venta' => [
                'id' => (int) $venta['id'],
                'folio' => (int) $venta['id'],
                'fecha_hora' => (string) ($venta['fecha_hora'] ?? ''),
                'origen' => (string) ($venta['origen'] ?? ''),
                'mesa_codigo' => $this->nullableString($venta['mesa_codigo'] ?? null),
                'cliente_nombre' => $venta['cliente_nombre'] ?? null,
                'estado' => (string) ($venta['estado'] ?? ''),
            ],
            'cuenta' => [
                'impresora' => $this->nullableString($config['impresora_comanda_general'] ?? null),
                'datos_negocio' => $this->buildDatosNegocio($config),
                'encabezados' => $encabezados,
                'pies' => $pies,
                'items' => $itemsCuenta,
                'subtotal' => round($subtotalCuenta, 2),
                'descuento' => [
                    'tipo' => (string) ($venta['descuento_tipo'] ?? 'ninguno'),
                    'descripcion' => $this->nullableString($venta['descuento_descripcion'] ?? null),
                    'monto' => round((float) ($venta['descuento_monto'] ?? 0), 2),
                ],
                'total' => round($totalVenta, 2),
            ],
        ]);
    }

    public function notaVentaFinalByVenta(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.crear');

        $ventaId = (int) $request->param('id');
        $venta = VentaModel::findById($ventaId);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        $config = ImpresionConfigModel::get();
        $detalleVenta = VentaModel::getDetalle($ventaId);
        $pagos = PagoModel::byVenta($ventaId);

        [$itemsCuenta, $subtotalCuenta] = $this->buildCuentaItems($detalleVenta);
        $encabezados = $this->decodeLines($config['ticket_encabezados_json'] ?? null, $config['ticket_texto_encabezado'] ?? null);
        $pies = $this->decodeLines($config['ticket_pies_json'] ?? null, $config['ticket_texto_pie'] ?? null);

        $totalVenta = (float) ($venta['total'] ?? $subtotalCuenta);
        $totalPagado = 0.0;
        $cambio = 0.0;
        $pagosSalida = [];

        foreach ($pagos as $pago) {
            $monto = (float) ($pago['monto'] ?? 0);
            $montoRecibido = $pago['monto_recibido'] !== null ? (float) $pago['monto_recibido'] : null;
            $totalPagado += $monto;
            if ($montoRecibido !== null && $montoRecibido > $monto) {
                $cambio += ($montoRecibido - $monto);
            }

            $pagosSalida[] = [
                'tipo' => (string) ($pago['tipo'] ?? ''),
                'monto' => $monto,
                'referencia' => $this->nullableString($pago['referencia'] ?? null),
            ];
        }

        Response::success([
            'venta' => [
                'id' => (int) $venta['id'],
                'folio' => (int) $venta['id'],
                'fecha_hora' => (string) ($venta['fecha_hora'] ?? ''),
                'origen' => (string) ($venta['origen'] ?? ''),
                'mesa_codigo' => $this->nullableString($venta['mesa_codigo'] ?? null),
                'cliente_nombre' => $venta['cliente_nombre'] ?? null,
                'estado' => (string) ($venta['estado'] ?? ''),
            ],
            'nota_venta_final' => [
                'impresora' => $this->nullableString($config['impresora_pagos'] ?? null),
                'datos_negocio' => $this->buildDatosNegocio($config),
                'encabezados' => $encabezados,
                'pies' => $pies,
                'items' => $itemsCuenta,
                'subtotal' => round($subtotalCuenta, 2),
                'descuento' => [
                    'tipo' => (string) ($venta['descuento_tipo'] ?? 'ninguno'),
                    'descripcion' => $this->nullableString($venta['descuento_descripcion'] ?? null),
                    'monto' => round((float) ($venta['descuento_monto'] ?? 0), 2),
                ],
                'total' => round($totalVenta, 2),
                'pagos' => $pagosSalida,
                'total_pagado' => round($totalPagado, 2),
                'saldo' => round(max($totalVenta - $totalPagado, 0), 2),
                'cambio' => round($cambio, 2),
            ],
        ]);
    }

    public function corteCaja(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'cortes.abrir');

        $corteId = (int) $request->param('id');
        $corte = CorteModel::findById($corteId);

        if ($corte === null) {
            Response::notFound('Corte no encontrado');
        }

        $config = ImpresionConfigModel::get();
        $encabezados = $this->decodeLines($config['ticket_encabezados_json'] ?? null, $config['ticket_texto_encabezado'] ?? null);
        $pies = $this->decodeLines($config['ticket_pies_json'] ?? null, $config['ticket_texto_pie'] ?? null);

        $fechaInicio = (string) $corte['fecha_apertura'];
        $fechaFin = $corte['fecha_cierre'] !== null ? (string) $corte['fecha_cierre'] : date('Y-m-d H:i:s');

        $db = Database::getInstance();

        $stmtVentas = $db->prepare(
            "SELECT COUNT(*) AS total_ventas, COALESCE(SUM(total), 0.00) AS monto_ventas
             FROM ventas
             WHERE estado = 'pagada'
               AND fecha_hora BETWEEN ? AND ?"
        );
        $stmtVentas->execute([$fechaInicio, $fechaFin]);
        $ventasResumen = $stmtVentas->fetch() ?: ['total_ventas' => 0, 'monto_ventas' => 0];

        $stmtPagos = $db->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN tipo = 'efectivo' THEN monto ELSE 0 END), 0.00) AS efectivo,
                COALESCE(SUM(CASE WHEN tipo = 'tarjeta' THEN monto ELSE 0 END), 0.00) AS tarjeta,
                COALESCE(SUM(CASE WHEN tipo = 'transferencia' THEN monto ELSE 0 END), 0.00) AS transferencia
             FROM pagos
             WHERE created_at BETWEEN ? AND ?"
        );
        $stmtPagos->execute([$fechaInicio, $fechaFin]);
        $pagosResumen = $stmtPagos->fetch() ?: ['efectivo' => 0, 'tarjeta' => 0, 'transferencia' => 0];

        $stmtDetalle = $db->prepare(
            "SELECT
                p.nombre AS producto,
                SUM(vd.cantidad) AS cantidad,
                ROUND(AVG(vd.precio_unitario), 2) AS precio_promedio,
                SUM(vd.subtotal) AS subtotal
             FROM venta_detalle vd
             JOIN ventas v ON v.id = vd.venta_id
             JOIN productos p ON p.id = vd.producto_id
             WHERE v.estado = 'pagada'
               AND v.fecha_hora BETWEEN ? AND ?
               AND vd.es_desglose_paquete = 0
             GROUP BY p.id, p.nombre
             ORDER BY subtotal DESC"
        );
        $stmtDetalle->execute([$fechaInicio, $fechaFin]);
        $ventasDetalle = $stmtDetalle->fetchAll();

                $stmtDescuentos = $db->prepare(
                        "SELECT
                                v.id AS venta_id,
                                v.fecha_hora,
                                u.nombre AS usuario,
                                v.descuento_tipo,
                                v.descuento_descripcion,
                                v.descuento_monto,
                                c.codigo AS cupon_codigo,
                                ROUND(v.total + COALESCE(v.descuento_monto, 0), 2) AS subtotal_bruto,
                                v.total AS total_cobrado
                         FROM ventas v
                         JOIN users u ON u.id = v.usuario_id
                         LEFT JOIN cupones c ON c.id = v.cupon_id
                         WHERE v.estado = 'pagada'
                             AND v.fecha_hora BETWEEN ? AND ?
                             AND COALESCE(v.descuento_monto, 0) > 0
                         ORDER BY v.fecha_hora ASC"
                );
                $stmtDescuentos->execute([$fechaInicio, $fechaFin]);
                $descuentosDetalle = $stmtDescuentos->fetchAll();

        $gastos = GastoModel::all(['corte_caja_id' => $corteId]);

        $stmtIngredientes = $db->prepare(
            "SELECT
                i.id,
                i.nombre,
                i.unidad,
                i.stock_actual,
                i.stock_minimo,
                COALESCE(SUM(CASE WHEN m.tipo = 'entrada' AND m.created_at BETWEEN ? AND ? THEN m.cantidad ELSE 0 END), 0.000) AS entradas_periodo,
                COALESCE(SUM(CASE WHEN m.tipo = 'salida' AND m.created_at BETWEEN ? AND ? THEN m.cantidad ELSE 0 END), 0.000) AS salidas_periodo
             FROM ingredientes i
             LEFT JOIN movimientos_inventario m ON m.ingrediente_id = i.id
             WHERE i.activo = 1
             GROUP BY i.id, i.nombre, i.unidad, i.stock_actual, i.stock_minimo
             ORDER BY i.nombre"
        );
        $stmtIngredientes->execute([$fechaInicio, $fechaFin, $fechaInicio, $fechaFin]);
        $inventarioIngredientes = $stmtIngredientes->fetchAll();

        $stmtProductosInv = $db->query(
            "SELECT id, nombre, unidad_stock, stock_actual, stock_minimo
             FROM productos
             WHERE inventariable = 1
               AND activo = 1
             ORDER BY nombre"
        );
        $inventarioProductos = $stmtProductosInv->fetchAll();

        $totalGastos = 0.0;
        foreach ($gastos as $gasto) {
            $totalGastos += (float) ($gasto['monto'] ?? 0);
        }

        Response::success([
            'corte' => [
                'id' => (int) $corte['id'],
                'fecha_apertura' => (string) $corte['fecha_apertura'],
                'fecha_cierre' => $corte['fecha_cierre'],
                'estado' => (string) $corte['estado'],
                'fondo_inicial' => (float) $corte['fondo_inicial'],
                'efectivo_contado' => $corte['efectivo_contado'] !== null ? (float) $corte['efectivo_contado'] : null,
                'diferencia' => $corte['diferencia'] !== null ? (float) $corte['diferencia'] : null,
                'observaciones' => $corte['observaciones'],
            ],
            'corte_de_caja' => [
                'impresora' => $this->nullableString($config['impresora_cortes'] ?? null),
                'datos_negocio' => $this->buildDatosNegocio($config),
                'encabezados' => $encabezados,
                'pies' => $pies,
                'resumen' => [
                    'total_ventas_count' => (int) ($ventasResumen['total_ventas'] ?? 0),
                    'total_ventas_monto' => round((float) ($ventasResumen['monto_ventas'] ?? 0), 2),
                    'pagos_efectivo' => round((float) ($pagosResumen['efectivo'] ?? 0), 2),
                    'pagos_tarjeta' => round((float) ($pagosResumen['tarjeta'] ?? 0), 2),
                    'pagos_transferencia' => round((float) ($pagosResumen['transferencia'] ?? 0), 2),
                    'total_gastos' => round($totalGastos, 2),
                ],
                'ventas_detalle' => $ventasDetalle,
                'descuentos_detalle' => $descuentosDetalle,
                'gastos' => $gastos,
                'inventario' => [
                    'ingredientes' => $inventarioIngredientes,
                    'productos_inventariables' => $inventarioProductos,
                ],
            ],
        ]);
    }

    public function acuseCancelacionByVenta(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.cancelar');

        $ventaId = (int) $request->param('id');
        $venta = VentaModel::findById($ventaId);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        if (($venta['estado'] ?? '') !== 'cancelada') {
            Response::error('La venta no esta cancelada', 422);
        }

        $config = ImpresionConfigModel::get();
        $encabezados = $this->decodeLines($config['ticket_encabezados_json'] ?? null, $config['ticket_texto_encabezado'] ?? null);
        $pies = $this->decodeLines($config['ticket_pies_json'] ?? null, $config['ticket_texto_pie'] ?? null);
        $detalleVenta = VentaModel::getDetalle($ventaId);
        [$itemsCuenta, $subtotalCuenta] = $this->buildCuentaItems($detalleVenta);

        $cancelacion = VentaCancelacionModel::lastByVentaId($ventaId);

        Response::success([
            'venta' => [
                'id' => (int) $venta['id'],
                'folio' => (int) $venta['id'],
                'fecha_hora' => (string) ($venta['fecha_hora'] ?? ''),
                'origen' => (string) ($venta['origen'] ?? ''),
                'mesa_codigo' => $this->nullableString($venta['mesa_codigo'] ?? null),
                'cliente_nombre' => $venta['cliente_nombre'] ?? null,
                'estado' => (string) ($venta['estado'] ?? ''),
            ],
            'acuse_cancelacion' => [
                'impresora' => $this->nullableString($config['impresora_pagos'] ?? null),
                'datos_negocio' => $this->buildDatosNegocio($config),
                'encabezados' => $encabezados,
                'pies' => $pies,
                'fecha_cancelacion' => $cancelacion['created_at'] ?? ($venta['updated_at'] ?? null),
                'cancelado_por' => $cancelacion['usuario_nombre'] ?? null,
                'motivo' => $cancelacion['motivo'] ?? ($venta['observaciones'] ?? null),
                'subtotal' => round($subtotalCuenta, 2),
                'descuento_monto' => round((float) ($venta['descuento_monto'] ?? 0), 2),
                'total' => round((float) ($venta['total'] ?? $subtotalCuenta), 2),
                'items' => $itemsCuenta,
            ],
        ]);
    }

    private function resolverImpresoraComanda(array $row, array $config): ?string
    {
        if ((int) ($config['usar_impresora_unica'] ?? 0) === 1) {
            return $this->nullableString($config['impresora_unica'] ?? null);
        }

        if ((int) ($row['usa_impresora_default'] ?? 1) === 0) {
            return $this->nullableString($row['impresora_nombre'] ?? null);
        }

        $area = (string) ($row['area_preparacion'] ?? 'general');
        if ($area === 'cocina') {
            return $this->nullableString($config['impresora_comanda_cocina'] ?? null)
                ?? $this->nullableString($config['impresora_comanda_general'] ?? null);
        }

        if ($area === 'bar') {
            return $this->nullableString($config['impresora_comanda_bar'] ?? null)
                ?? $this->nullableString($config['impresora_comanda_general'] ?? null);
        }

        return $this->nullableString($config['impresora_comanda_general'] ?? null);
    }

    private function extraerExtrasDesdeNota(string $nota): array
    {
        if ($nota === '') {
            return [];
        }

        $result = [];
        foreach (preg_split('/\r\n|\r|\n/', $nota) as $line) {
            $normalized = trim((string) $line, " \t\n\r\0\x0B*");
            if ($normalized === '' || stripos($normalized, 'extra:') !== 0) {
                continue;
            }
            $result[] = trim(substr($normalized, 6));
        }

        return $result;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $text = trim((string) $value);
        return $text !== '' ? $text : null;
    }

    private function decodeLines(mixed $json, mixed $fallback): array
    {
        $lines = [];

        if (is_string($json) && trim($json) !== '') {
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                foreach ($decoded as $line) {
                    $text = trim((string) $line);
                    if ($text !== '') {
                        $lines[] = $text;
                    }
                }
            }
        }

        if ($lines === [] && $fallback !== null) {
            $text = trim((string) $fallback);
            if ($text !== '') {
                $lines[] = $text;
            }
        }

        return $lines;
    }

    private function buildCuentaItems(array $detalleVenta): array
    {
        $itemsCuenta = [];
        $subtotalCuenta = 0.0;

        foreach ($detalleVenta as $row) {
            if ((int) ($row['es_desglose_paquete'] ?? 0) === 1) {
                continue;
            }

            $importe = (float) ($row['subtotal'] ?? ((float) $row['cantidad'] * (float) $row['precio_unitario']));
            $subtotalCuenta += $importe;

            $itemsCuenta[] = [
                'producto' => (string) $row['producto_nombre'],
                'cantidad' => (float) $row['cantidad'],
                'precio_unitario' => (float) $row['precio_unitario'],
                'importe' => $importe,
                'nota' => $this->nullableString($row['nota'] ?? null),
            ];
        }

        return [$itemsCuenta, $subtotalCuenta];
    }

    private function buildDatosNegocio(array $config): array
    {
        return [
            'establecimiento' => $this->nullableString($config['establecimiento'] ?? null),
            'sucursal' => $this->nullableString($config['sucursal'] ?? null),
            'direccion' => $this->nullableString($config['direccion'] ?? null),
            'telefono' => $this->nullableString($config['telefono'] ?? null),
            'celular' => $this->nullableString($config['celular'] ?? null),
            'rfc' => $this->nullableString($config['rfc'] ?? null),
        ];
    }
}
