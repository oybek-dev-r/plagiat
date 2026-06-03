<?php

namespace App\Core;

/**
 * Helper for building HTTP responses (JSON, redirects, status codes).
 */
class Response
{
    public static function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(string $message, array $extra = []): void
    {
        self::json(array_merge(['success' => true, 'message' => $message], $extra));
    }

    public static function error(string $message, int $status = 422, array $extra = []): void
    {
        self::json(array_merge(['success' => false, 'message' => $message], $extra), $status);
    }

    public static function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    /**
     * Prevent the browser (especially mobile) from caching a page.
     * Used on the login page so the CSRF token is always fresh.
     */
    public static function noCache(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    public static function abort(int $status, string $message = ''): void
    {
        http_response_code($status);
        $titles = [403 => 'Ruxsat yo\'q', 404 => 'Topilmadi', 500 => 'Server xatosi'];
        $title = $titles[$status] ?? 'Xatolik';
        echo "<!DOCTYPE html><html lang='uz'><head><meta charset='utf-8'>"
            . "<title>$status — $title</title>"
            . "<style>body{font-family:system-ui,sans-serif;display:flex;height:100vh;align-items:center;justify-content:center;margin:0;background:#f8f9fa;color:#343a40}"
            . ".box{text-align:center}h1{font-size:5rem;margin:0;color:#0d6efd}p{font-size:1.25rem}</style></head>"
            . "<body><div class='box'><h1>$status</h1><p>$title</p>"
            . ($message ? "<p style='color:#6c757d'>" . htmlspecialchars($message) . "</p>" : "")
            . "<a href='/'>Bosh sahifaga qaytish</a></div></body></html>";
        exit;
    }
}
