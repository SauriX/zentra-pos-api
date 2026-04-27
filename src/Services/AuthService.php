<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Logger;
use App\Models\UserModel;

final class AuthService
{
    public function login(string $username, string $password): array
    {
        $user = UserModel::findByUsername($username);

        if ($user === null || !password_verify($password, $user['password'])) {
            Logger::audit('auth.login.failed', [
                'username' => $username,
            ]);

            return ['success' => false, 'message' => 'Credenciales inválidas'];
        }

        UserModel::updateLastAccess((int) $user['id']);

        $permissions = array_filter(
            explode(',', $user['permissions_csv'] ?? ''),
            fn (string $p): bool => $p !== ''
        );

        $token = Auth::generateToken([
            'sub'         => (int) $user['id'],
            'username'    => $user['username'],
            'nombre'      => $user['nombre'],
            'permissions' => array_values($permissions),
        ]);

        Logger::audit('auth.login.success', [
            'user_id' => (int) $user['id'],
            'username' => (string) $user['username'],
        ]);

        return [
            'success' => true,
            'token'   => $token,
            'user'    => [
                'id'       => (int) $user['id'],
                'nombre'   => $user['nombre'],
                'username' => $user['username'],
            ],
        ];
    }
}
