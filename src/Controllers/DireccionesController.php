<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\ClienteDireccionModel;
use App\Models\ClienteModel;

final class DireccionesController
{
    public function buscarPorTelefono(Request $request): void
    {
        AuthMiddleware::handle($request);
        $telefono = trim((string) $request->query('telefono', ''));

        if ($telefono === '') {
            Response::error('telefono es requerido', 422);
        }

        Response::success(ClienteDireccionModel::findByTelefono($telefono));
    }

    public function indexByCliente(Request $request): void
    {
        AuthMiddleware::handle($request);
        $clienteId = (int) $request->param('id');

        if (ClienteModel::findById($clienteId) === null) {
            Response::notFound('Cliente no encontrado');
        }

        Response::success(ClienteDireccionModel::byClienteId($clienteId));
    }

    public function storeByCliente(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.crear');

        $clienteId = (int) $request->param('id');
        $cliente = ClienteModel::findById($clienteId);

        if ($cliente === null) {
            Response::notFound('Cliente no encontrado');
        }

        $direccion = trim((string) $request->input('direccion', ''));
        if ($direccion === '') {
            Response::error('direccion es requerida', 422);
        }

        $alias = $request->input('alias');
        $telefono = $request->input('telefono') !== null
            ? trim((string) $request->input('telefono'))
            : ($cliente['telefono'] ?: null);
        $referencias = $request->input('referencias');
        $principal = (bool) ($request->input('principal', false));

        $id = ClienteDireccionModel::create(
            $clienteId,
            $direccion,
            $alias !== null ? trim((string) $alias) : null,
            $telefono !== '' ? $telefono : null,
            $referencias !== null ? trim((string) $referencias) : null,
            $principal
        );

        if ($principal) {
            ClienteDireccionModel::setPrincipal($clienteId, $id);
        }

        Response::created(ClienteDireccionModel::findById($id), 'Dirección guardada');
    }

    public function marcarPrincipal(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'ventas.crear');

        $id = (int) $request->param('id');
        $direccion = ClienteDireccionModel::findById($id);

        if ($direccion === null) {
            Response::notFound('Dirección no encontrada');
        }

        ClienteDireccionModel::setPrincipal((int) $direccion['cliente_id'], $id);
        Response::success(ClienteDireccionModel::findById($id), 'Dirección principal actualizada');
    }
}
