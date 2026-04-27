<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;

final class AuthController
{
    public function login(Request $request): void
    {
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');

        if ($username === '' || $password === '') {
            Response::error('username y password son requeridos', 422);
        }

        $result = (new AuthService())->login($username, $password);

        if (!$result['success']) {
            Response::error($result['message'], 401);
        }

        Response::success([
            'token' => $result['token'],
            'user'  => $result['user'],
        ], 'Login exitoso');
    }
}
