<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\RoleModel;
use App\Models\PermissionModel;
use PDOException;

final class RolesController
{
    public function index(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $roles = RoleModel::all();
        foreach ($roles as &$role) {
            $role['permissions'] = RoleModel::getPermissions((int) $role['id']);
        }

        Response::success($roles);
    }

    public function store(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $nombre = trim((string) $request->input('nombre', ''));

        if ($nombre === '') {
            Response::error('El nombre es requerido', 422);
        }

        try {
            $id   = RoleModel::create($nombre);
            $role = RoleModel::findById($id);
            $role['permissions'] = [];

            Response::created($role, 'Rol creado');
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                Response::error('El rol ya existe', 409);
            }
            Response::serverError('Error al crear rol');
        }
    }

    public function assignPermissions(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id   = (int) $request->param('id');
        $role = RoleModel::findById($id);

        if ($role === null) {
            Response::notFound('Rol no encontrado');
        }

        $permissionIds = $request->input('permission_ids', []);

        if (!is_array($permissionIds)) {
            Response::error('permission_ids debe ser un arreglo', 422);
        }

        RoleModel::syncPermissions($id, array_map('intval', $permissionIds));

        $role['permissions'] = RoleModel::getPermissions($id);

        Response::success($role, 'Permisos actualizados');
    }

    public function permissions(Request $request): void
    {
        AuthMiddleware::handle($request);
        Response::success(PermissionModel::all());
    }
}
