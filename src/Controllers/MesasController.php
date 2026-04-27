<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\MesaModel;

final class MesasController
{
    public function index(Request $request): void
    {
        AuthMiddleware::handle($request);
        Response::success(MesaModel::all(true));
    }

    public function show(Request $request): void
    {
        AuthMiddleware::handle($request);
        $codigo = strtoupper(trim((string) $request->param('codigo')));

        $mesa = MesaModel::findByCodigo($codigo);
        if ($mesa === null) {
            Response::notFound('Mesa no encontrada');
        }

        Response::success($mesa);
    }

    public function store(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.crear');

        $codigo = strtoupper(trim((string) $request->input('codigo', '')));
        $descripcion = $request->input('descripcion');

        if ($codigo === '' || $codigo === 'BARRA') {
            Response::error('codigo de mesa inválido', 422);
        }

        if (MesaModel::findByCodigo($codigo) !== null) {
            Response::error('La mesa ya existe', 409);
        }

        MesaModel::create($codigo, $descripcion !== null ? trim((string) $descripcion) : null);
        Response::created(MesaModel::findByCodigo($codigo), 'Mesa creada');
    }

    public function liberar(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.crear');

        $codigo = strtoupper(trim((string) $request->param('codigo')));
        if ($codigo === 'BARRA') {
            Response::error('BARRA se cierra en automático', 422);
        }

        if (MesaModel::findByCodigo($codigo) === null) {
            Response::notFound('Mesa no encontrada');
        }

        MesaModel::cerrarPorCodigo($codigo);
        Response::success(MesaModel::findByCodigo($codigo), 'Mesa cerrada');
    }
}
