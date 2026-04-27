<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\ClienteModel;

final class ClientesController
{
    public function index(Request $request): void
    {
        AuthMiddleware::handle($request);

        $activo = $request->query('activo');
        $filter = $activo !== null ? (bool) (int) $activo : null;

        Response::success(ClienteModel::all($filter));
    }

    public function show(Request $request): void
    {
        AuthMiddleware::handle($request);
        $id     = (int) $request->param('id');
        $cliente = ClienteModel::findById($id);

        if ($cliente === null) {
            Response::notFound('Cliente no encontrado');
        }

        Response::success($cliente);
    }

    public function store(Request $request): void
    {
        AuthMiddleware::handle($request);

        $nombre = trim((string) $request->input('nombre', ''));
        if ($nombre === '') {
            Response::error('El campo nombre es requerido', 422);
        }

        $id = ClienteModel::create([
            'nombre'    => $nombre,
            'telefono'  => $request->input('telefono'),
            'email'     => $request->input('email'),
            'direccion' => $request->input('direccion'),
        ]);

        Response::created(ClienteModel::findById($id), 'Cliente creado');
    }

    public function update(Request $request): void
    {
        AuthMiddleware::handle($request);
        $id = (int) $request->param('id');

        if (ClienteModel::findById($id) === null) {
            Response::notFound('Cliente no encontrado');
        }

        $fields = [];
        $allowed = ['nombre', 'telefono', 'email', 'direccion'];

        foreach ($allowed as $key) {
            if ($request->has($key)) {
                $fields[$key] = $request->input($key);
            }
        }

        if (isset($fields['nombre']) && trim($fields['nombre']) === '') {
            Response::error('El nombre no puede estar vacío', 422);
        }

        ClienteModel::update($id, $fields);
        Response::success(ClienteModel::findById($id), 'Cliente actualizado');
    }

    public function toggle(Request $request): void
    {
        AuthMiddleware::handle($request);
        $id = (int) $request->param('id');

        if (ClienteModel::findById($id) === null) {
            Response::notFound('Cliente no encontrado');
        }

        ClienteModel::toggleActivo($id);
        Response::success(ClienteModel::findById($id), 'Estado actualizado');
    }
}
