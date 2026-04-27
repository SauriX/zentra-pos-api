<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\CorteModel;
use App\Models\GastoModel;
use App\Services\CorteService;

final class CortesController
{
    public function index(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'cortes.abrir');

        Response::success(CorteModel::all());
    }

    public function show(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'cortes.abrir');

        $id    = (int) $request->param('id');
        $corte = CorteModel::findById($id);

        if ($corte === null) {
            Response::notFound('Corte no encontrado');
        }

        $corte['gastos'] = GastoModel::all(['corte_caja_id' => $id]);

        Response::success($corte);
    }

    public function store(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'cortes.abrir');

        $fondoInicial = (float) $request->input('fondo_inicial', 0.0);

        if ($fondoInicial < 0) {
            Response::error('El fondo inicial no puede ser negativo', 422);
        }

        $result = (new CorteService())->abrir((int) $claims->sub, $fondoInicial);

        if (!$result['success']) {
            Response::error($result['message'], 422);
        }

        Response::created(CorteModel::findById($result['corte_id']), 'Corte abierto');
    }

    public function cerrar(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'cortes.cerrar');

        $id = (int) $request->param('id');

        $efectivoContado = $request->input('efectivo_contado');
        if ($efectivoContado === null) {
            Response::error('efectivo_contado es requerido', 422);
        }

        $result = (new CorteService())->cerrar(
            $id,
            (float) $efectivoContado,
            $request->input('observaciones')
        );

        if (!$result['success']) {
            Response::error($result['message'], 422);
        }

        Response::success($result, 'Corte cerrado');
    }
}
