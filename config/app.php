<?php

declare(strict_types=1);

return [
    'jwt_secret' => $_ENV['JWT_SECRET'] ?? 'zentra-pos-secret-change-in-production',
    'jwt_ttl'    => (int) ($_ENV['JWT_TTL'] ?? 43200), // 12 hours in seconds
    'debug'      => (bool) ($_ENV['APP_DEBUG'] ?? false),
];
