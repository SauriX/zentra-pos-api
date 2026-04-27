<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\VentaModel;
use App\Models\PagoModel;
use App\Services\VentaService;

final class PagosController
{
    public function index(Request $request): void
    {
        AuthMiddleware::handle($request);
        $id    = (int) $request->param('id');
        $venta = VentaModel::findById($id);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        $pagos   = PagoModel::byVenta($id);
        $resumen = PagoModel::resumen($id);

        Response::success([
            'venta_id' => $id,
            'pagos'    => $pagos,
            'resumen'  => $resumen,
        ]);
    }

    public function store(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.cobrar');

        $id    = (int) $request->param('id');
        $venta = VentaModel::findById($id);

        if ($venta === null) {
            Response::notFound('Venta no encontrada');
        }

        $tipo          = (string) $request->input('tipo', '');
        $monto         = (float) $request->input('monto', 0);
        $montoRecibido = $request->input('monto_recibido');
        $referencia    = $request->input('referencia');

        if ($monto <= 0) {
            Response::error('El monto debe ser mayor a 0', 422);
        }

        $result = (new VentaService())->pagar(
            $id,
            $tipo,
            $monto,
            $montoRecibido !== null ? (float) $montoRecibido : null,
            $referencia !== null ? (string) $referencia : null
        );

        if (!$result['success']) {
            Response::error($result['message'], 422);
        }

        Response::success([
            'pago_id' => $result['pago_id'],
            'cambio'  => $result['cambio'],
            'saldo'   => $result['saldo'],
            'venta'   => VentaModel::findById($id),
            'pagos'   => PagoModel::byVenta($id),
        ], 'Pago registrado');
    }
}
