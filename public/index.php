<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Logger;

// CORS headers
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header('Access-Control-Allow-Origin: ' . $origin);
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Max-Age: 86400');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
	http_response_code(204);
	exit;
}

// Global error handler
set_exception_handler(static function (Throwable $e): never {
	Logger::error('Unhandled exception', [
		'class' => get_class($e),
		'message' => $e->getMessage(),
		'file' => $e->getFile(),
		'line' => $e->getLine(),
	]);

	$config = require __DIR__ . '/../config/app.php';
	if ($config['debug']) {
		Response::serverError($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
	}
	Response::serverError('An unexpected error occurred');
});

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

$router  = new Router();
$request = new Request();

$router->load(__DIR__ . '/../routes/web.php');
$router->dispatch($request);
