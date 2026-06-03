<?php

namespace App\Core;

/**
 * Simple PHP template renderer with layout support.
 */
class View
{
    protected static string $viewPath;

    public static function setPath(string $path): void
    {
        self::$viewPath = rtrim($path, '/\\');
    }

    /**
     * Render a view inside an optional layout.
     * View files use dot notation: 'admin.dashboard' => Views/admin/dashboard.php
     */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts.app'): string
    {
        $content = self::renderPartial($view, $data);

        if ($layout !== null) {
            $data['content'] = $content;
            return self::renderPartial($layout, $data);
        }

        return $content;
    }

    public static function renderPartial(string $view, array $data = []): string
    {
        $file = self::$viewPath . DIRECTORY_SEPARATOR . str_replace('.', DIRECTORY_SEPARATOR, $view) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: {$view} ({$file})");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return ob_get_clean();
    }

    public static function display(string $view, array $data = [], ?string $layout = 'layouts.app'): void
    {
        echo self::render($view, $data, $layout);
    }
}
