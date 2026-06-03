<?php
/**
 * Front controller — single entry point for all HTTP requests.
 */

use App\Core\Request;
use App\Core\Router;
use App\Core\Response;
use App\Core\Config;

require dirname(__DIR__) . '/bootstrap.php';

$router = new Router();

// Load route definitions
require BASE_PATH . '/routes/web.php';

try {
    $router->dispatch(new Request());
} catch (\Throwable $e) {
    if (Config::get('app.debug')) {
        http_response_code(500);
        echo '<pre style="background:#1e1e1e;color:#ff6b6b;padding:1.5rem;font-family:monospace;">';
        echo 'ERROR: ' . e($e->getMessage()) . "\n\n";
        echo 'FILE: ' . e($e->getFile()) . ':' . $e->getLine() . "\n\n";
        echo e($e->getTraceAsString());
        echo '</pre>';
    } else {
        error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        Response::abort(500, 'Serverda kutilmagan xatolik yuz berdi.');
    }
}
