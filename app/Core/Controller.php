<?php

namespace App\Core;

/**
 * Base controller with shared view/response/auth helpers.
 */
abstract class Controller
{
    protected Request $request;

    public function __construct()
    {
        $this->request = new Request();
    }

    protected function view(string $view, array $data = [], ?string $layout = 'layouts.app'): void
    {
        // Make common globals available to every view
        $data['_auth']  = Auth::user();
        $data['_flash'] = [
            'success' => Session::flash('success'),
            'error'   => Session::flash('error'),
            'warning' => Session::flash('warning'),
        ];
        View::display($view, $data, $layout);
    }

    protected function json(mixed $data, int $status = 200): void
    {
        Response::json($data, $status);
    }

    protected function redirect(string $url): void
    {
        Response::redirect($url);
    }

    protected function back(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        Response::redirect($referer);
    }

    /** Validate CSRF for mutating requests; aborts on failure. */
    protected function verifyCsrf(): void
    {
        $method = $this->request->method();
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            if (!Csrf::verify(Csrf::fromRequest())) {
                if ($this->request->isAjax()) {
                    Response::error('Sahifa muddati tugagan. Sahifani yangilab, qaytadan urinib ko\'ring.', 419);
                }
                // Non-AJAX (oddiy form): 419 sahifa o'rniga ortga qaytarib, xabar beramiz.
                // Bu mobil brauzerda eski sahifadan jo'natilgan formani yumshoq hal qiladi.
                Session::flash('error', 'Sahifa muddati tugagan. Iltimos, qaytadan urinib ko\'ring.');
                $referer = $_SERVER['HTTP_REFERER'] ?? '/';
                Response::redirect($referer);
            }
        }
    }

    protected function validate(array $rules, array $labels = []): Validator
    {
        return new Validator($this->request->all(), $rules, $labels);
    }
}
