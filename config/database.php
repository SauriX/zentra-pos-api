<?php

declare(strict_types=1);

return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'database' => 'zentra_pos',
    'username' => 'root',
    'password' => $_ENV['DB_PASSWORD'] ?? 'root',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];
