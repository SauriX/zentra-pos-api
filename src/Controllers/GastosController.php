<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\GastoModel;
use App\Models\CorteModel;

final class GastosController
{
    public function index(Request $request): void
    {
        AuthMiddleware::handle($request);

        $filters = array_filter([
            'corte_caja_id' => $request->query('corte_caja_id') ? (int) $request->query('corte_caja_id') : null,
            'fecha_desde'   => $request->query('fecha_desde'),
            'fecha_hasta'   => $request->query('fecha_hasta'),
        ], fn ($v) => $v !== null);

        Response::success(GastoModel::all($filters));
    }

    public function store(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);

        $concepto    = trim((string) $request->input('concepto', ''));
        $monto       = (float) $request->input('monto', 0);
        $corteCajaId = $request->input('corte_caja_id') ? (int) $request->input('corte_caja_id') : null;

        if ($concepto === '') {
            Response::error('El concepto es requerido', 422);
        }

        if ($monto <= 0) {
            Response::error('El monto debe ser mayor a 0', 422);
        }

        if ($corteCajaId !== null && CorteModel::findById($corteCajaId) === null) {
            Response::error('Corte de caja no encontrado', 422);
        }

        $id = GastoModel::create((int) $claims->sub, $concepto, $monto, $corteCajaId);

        Response::created(GastoModel::findById($id), 'Gasto registrado');
    }

    public function destroy(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);

        $id    = (int) $request->param('id');
        $gasto = GastoModel::findById($id);

        if ($gasto === null) {
            Response::notFound('Gasto no encontrado');
        }

        GastoModel::delete($id);
        Response::noContent();
    }
}
