<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Core\Middleware;
use App\Core\Response;
use App\Models\ActivityLog;

class AuthController extends Controller
{
    /** Show login form. */
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect(Middleware::homeForRole(Auth::role()));
        }
        // Prevent caching so the CSRF token is never stale (fixes mobile 419)
        Response::noCache();
        $this->view('auth.login', ['title' => 'Tizimga kirish'], 'layouts.auth');
    }

    /** Handle login submission. */
    public function login(): void
    {
        $this->verifyCsrf();

        $validator = $this->validate([
            'username' => 'required',
            'password' => 'required',
        ], [
            'username' => 'Login',
            'password' => 'Parol',
        ]);

        if ($validator->fails()) {
            Session::flash('error', $validator->firstError());
            $this->redirect('/login');
        }

        $username = $this->request->input('username');
        $password = $this->request->input('password');

        if (!Auth::attempt($username, $password)) {
            ActivityLog::record('login_failed', 'auth', "Login: {$username}");
            Session::flash('error', 'Login yoki parol noto\'g\'ri.');
            $this->redirect('/login');
        }

        ActivityLog::record('login', 'auth', 'Tizimga kirdi');
        Session::flash('success', 'Xush kelibsiz, ' . (Auth::user()['full_name'] ?? '') . '!');
        $this->redirect(Middleware::homeForRole(Auth::role()));
    }

    public function logout(): void
    {
        $this->verifyCsrf();
        ActivityLog::record('logout', 'auth', 'Tizimdan chiqdi');
        Auth::logout();
        Session::flash('success', 'Tizimdan muvaffaqiyatli chiqdingiz.');
        $this->redirect('/login');
    }
}
