<?php
/**
 * Application configuration.
 * Values are pulled from environment (.env) with sensible defaults.
 */

use App\Core\Env;

return [
    'app' => [
        'name'  => Env::get('APP_NAME', 'Antiplagiat Tizimi'),
        'env'   => Env::get('APP_ENV', 'local'),
        'debug' => Env::bool('APP_DEBUG', true),
        'url'   => Env::get('APP_URL', 'http://localhost'),
        'key'   => Env::get('APP_KEY', ''),
        'tz'    => 'Asia/Tashkent',
    ],

    'db' => [
        'host'    => Env::get('DB_HOST', '127.0.0.1'),
        'port'    => Env::get('DB_PORT', '3306'),
        'name'    => Env::get('DB_NAME', 'plagiat'),
        'user'    => Env::get('DB_USER', 'root'),
        'pass'    => Env::get('DB_PASS', ''),
        'charset' => Env::get('DB_CHARSET', 'utf8mb4'),
    ],

    'upload' => [
        'max_size'    => (int) Env::get('UPLOAD_MAX_SIZE', 20971520),
        'path'        => Env::get('UPLOAD_PATH', 'storage/uploads'),
        'allowed_ext' => ['pdf', 'docx', 'doc', 'txt'],
        'allowed_mime' => [
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/msword',
            'text/plain',
        ],
    ],

    'detection' => [
        'plagiarism_threshold' => (int) Env::get('PLAGIARISM_THRESHOLD', 60),
        'ai_usage_threshold'   => (int) Env::get('AI_USAGE_THRESHOLD', 60),
    ],

    'session' => [
        'name'     => 'PLAGIAT_SESSID',
        'lifetime' => 7200, // 2 hours
    ],
];
