<?php

declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use stdClass;

final class AuthMiddleware
{
    public static function handle(Request $request): stdClass
    {
        $token = $request->bearerToken();

        if ($token === null) {
            Response::unauthorized('Token not provided');
        }

        $claims = Auth::validateToken($token);

        if ($claims === null) {
            Response::unauthorized('Invalid or expired token');
        }

        return $claims;
    }

    public static function requirePermission(stdClass $claims, string $permission): void
    {
        $permissions = (array) ($claims->permissions ?? []);
        if (!in_array($permission, $permissions, true)) {
            Response::forbidden("Permission required: {$permission}");
        }
    }
}
