<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Middleware\AuthMiddleware;
use App\Core\Request;
use App\Core\Response;
use App\Models\UserModel;
use App\Models\RoleModel;
use PDOException;

final class UsuariosController
{
    public function index(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar'); // admin access

        Response::success(UserModel::all());
    }

    public function show(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id   = (int) $request->param('id');
        $user = UserModel::findById($id);

        if ($user === null) {
            Response::notFound('Usuario no encontrado');
        }

        unset($user['password']);
        Response::success($user);
    }

    public function store(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $nombre   = trim((string) $request->input('nombre', ''));
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');

        $errors = [];
        if ($nombre === '') {
            $errors['nombre'] = 'El nombre es requerido';
        }
        if ($username === '') {
            $errors['username'] = 'El username es requerido';
        }
        if (strlen($password) < 6) {
            $errors['password'] = 'La contraseña debe tener al menos 6 caracteres';
        }

        if (!empty($errors)) {
            Response::error('Datos inválidos', 422, $errors);
        }

        try {
            $id = UserModel::create($nombre, $username, $password);

            // Assign roles if provided
            $roleIds = $request->input('role_ids', []);
            if (is_array($roleIds)) {
                foreach ($roleIds as $roleId) {
                    UserModel::assignRole($id, (int) $roleId);
                }
            }

            $user = UserModel::findById($id);
            unset($user['password']);

            Response::created($user, 'Usuario creado');
        } catch (PDOException $e) {
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                Response::error('El username ya existe', 409);
            }
            Response::serverError('Error al crear usuario');
        }
    }

    public function update(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id   = (int) $request->param('id');
        $user = UserModel::findById($id);

        if ($user === null) {
            Response::notFound('Usuario no encontrado');
        }

        $fields  = [];
        $allowed = ['nombre', 'username'];

        foreach ($allowed as $key) {
            if ($request->has($key)) {
                $val = trim((string) $request->input($key));
                if ($val === '') {
                    Response::error("El campo {$key} no puede estar vacío", 422);
                }
                $fields[$key] = $val;
            }
        }

        UserModel::update($id, $fields);

        // Sync roles if provided
        if ($request->has('role_ids')) {
            $roleIds = (array) $request->input('role_ids');
            // Remove all existing roles and re-assign
            $existing = UserModel::findById($id);
            foreach (explode(',', $existing['roles_csv'] ?? '') as $r) {
                $role = RoleModel::findByName($r);
                if ($role) {
                    UserModel::revokeRole($id, (int) $role['id']);
                }
            }
            foreach ($roleIds as $roleId) {
                UserModel::assignRole($id, (int) $roleId);
            }
        }

        $user = UserModel::findById($id);
        unset($user['password']);

        Response::success($user, 'Usuario actualizado');
    }

    public function toggle(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);
        AuthMiddleware::requirePermission($claims, 'productos.editar');

        $id   = (int) $request->param('id');
        $user = UserModel::findById($id);

        if ($user === null) {
            Response::notFound('Usuario no encontrado');
        }

        UserModel::toggleActivo($id);

        $user = UserModel::findById($id);
        unset($user['password']);

        Response::success($user, 'Estado actualizado');
    }

    public function changePassword(Request $request): void
    {
        $claims = AuthMiddleware::handle($request);

        $id = (int) $request->param('id');

        // Users can change their own password; admins can change any
        $isAdmin       = in_array('productos.editar', (array) ($claims->permissions ?? []), true);
        $isOwnAccount  = (int) $claims->sub === $id;

        if (!$isAdmin && !$isOwnAccount) {
            Response::forbidden('No tiene permiso para cambiar esta contraseña');
        }

        if (UserModel::findById($id) === null) {
            Response::notFound('Usuario no encontrado');
        }

        $password = (string) $request->input('password', '');
        if (strlen($password) < 6) {
            Response::error('La contraseña debe tener al menos 6 caracteres', 422);
        }

        UserModel::updatePassword($id, $password);
        Response::success(null, 'Contraseña actualizada');
    }
}
