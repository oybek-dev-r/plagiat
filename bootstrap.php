<?php
/**
 * Application bootstrap: load env, config, autoloader, helpers, session.
 * Returns a configured Router-ready environment.
 */

define('BASE_PATH', __DIR__);
define('APP_PATH', BASE_PATH . '/app');
define('STORAGE_PATH', BASE_PATH . '/storage');

require APP_PATH . '/Core/Env.php';
require APP_PATH . '/Core/Autoloader.php';

use App\Core\Env;
use App\Core\Config;
use App\Core\Autoloader;
use App\Core\Session;
use App\Core\View;

// 1. Environment
Env::load(BASE_PATH . '/.env');

// 2. Autoloader for App\ namespace
Autoloader::register(APP_PATH);

// 3. Composer autoload (optional — for PDF/DOCX libraries if installed)
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
}

// 4. Config
Config::load(BASE_PATH . '/config/config.php');

// 5. Timezone + error display
date_default_timezone_set(Config::get('app.tz', 'Asia/Tashkent'));
if (Config::get('app.debug')) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// 6. Helpers
require APP_PATH . '/Helpers/functions.php';

// 7. View path
View::setPath(APP_PATH . '/Views');

// 8. Session
Session::start();
