<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Logger
{
    public static function error(string $message, array $context = []): void
    {
        self::write('errors.log', [
            'type' => 'error',
            'message' => $message,
            'context' => $context,
        ]);
    }

    public static function audit(string $event, array $context = []): void
    {
        self::write('audit.log', [
            'type' => 'audit',
            'event' => $event,
            'context' => $context,
        ]);
    }

    private static function write(string $fileName, array $payload): void
    {
        try {
            $dir = __DIR__ . '/../../storage/logs';
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }

            $record = array_merge([
                'timestamp' => date('c'),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'method' => $_SERVER['REQUEST_METHOD'] ?? null,
                'path' => $_SERVER['REQUEST_URI'] ?? null,
            ], $payload);

            file_put_contents(
                $dir . '/' . $fileName,
                json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
                FILE_APPEND | LOCK_EX
            );
        } catch (Throwable) {
            // Logging should never interrupt the request flow.
        }
    }
}
