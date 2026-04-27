<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\CategoriaModel;

final class CategoriasController
{
    public function index(Request $request): void
    {
        AuthMiddleware::handle($request);
        $soloActivos = filter_var($request->query('activo', false), FILTER_VALIDATE_BOOLEAN);
        Response::success(CategoriaModel::all($soloActivos));
    }

    public function show(Request $request): void
    {
        AuthMiddleware::handle($request);
        $id = (int) $request->param('id');
        $categoria = CategoriaModel::findById($id);

        if ($categoria === null) {
            Response::notFound('Categoría no encontrada');
        }

        Response::success($categoria);
    }

    public function store(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $nombre = trim((string) $request->input('nombre', ''));

        if ($nombre === '') {
            Response::error('El campo nombre es requerido', 422);
        }

        if (strlen($nombre) > 100) {
            Response::error('El nombre no puede superar 100 caracteres', 422);
        }

        $id = CategoriaModel::create($nombre);
        Response::created(CategoriaModel::findById($id), 'Categoría creada');
    }

    public function update(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id     = (int) $request->param('id');
        $nombre = trim((string) $request->input('nombre', ''));

        if ($nombre === '') {
            Response::error('El campo nombre es requerido', 422);
        }

        if (CategoriaModel::findById($id) === null) {
            Response::notFound('Categoría no encontrada');
        }

        CategoriaModel::update($id, $nombre);
        Response::success(CategoriaModel::findById($id), 'Categoría actualizada');
    }

    public function toggle(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id = (int) $request->param('id');

        if (CategoriaModel::findById($id) === null) {
            Response::notFound('Categoría no encontrada');
        }

        CategoriaModel::toggleActivo($id);
        Response::success(CategoriaModel::findById($id), 'Estado actualizado');
    }
}
