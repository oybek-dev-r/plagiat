<?php

namespace App\Core;

/**
 * Static config registry. Loaded once from config/config.php.
 */
class Config
{
    protected static array $items = [];

    public static function load(string $file): void
    {
        if (is_file($file)) {
            self::$items = require $file;
        }
    }

    /**
     * Dot-notation accessor: Config::get('db.host').
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = self::$items;
        foreach ($segments as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }
        return $value;
    }
}
