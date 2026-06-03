<?php
/**
 * Application route definitions.
 * @var \App\Core\Router $router
 */

use App\Core\Auth;
use App\Core\Middleware;
use App\Core\Response;
use App\Controllers\AuthController;
use App\Controllers\NotificationController;
use App\Controllers\Admin;
use App\Controllers\Teacher;
use App\Controllers\Student;

// ---- Root: redirect by role ----
$router->get('/', function () {
    Response::redirect(Auth::check() ? Middleware::homeForRole(Auth::role()) : '/login');
});

// ---- Authentication ----
$router->get('/login',  [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'],     ['guest']);
$router->post('/logout', [AuthController::class, 'logout'],   ['auth']);

// ---- Shared: Notifications ----
$router->group(['prefix' => '/notifications', 'middleware' => ['auth']], function ($r) {
    $r->get('/list',        [NotificationController::class, 'list']);
    $r->post('/read-all',   [NotificationController::class, 'readAll']);
    $r->post('/{id}/read',  [NotificationController::class, 'read']);
});

// =====================================================================
//  ADMIN
// =====================================================================
$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'role:admin']], function ($r) {
    $r->get('/dashboard', [Admin\DashboardController::class, 'index']);
    $r->get('/dashboard/charts', [Admin\DashboardController::class, 'charts']);
    $r->get('/logs', [Admin\DashboardController::class, 'logs']);

    // Generic CRUD pattern per resource
    $resources = [
        'universities'   => Admin\UniversityController::class,
        'teachers'       => Admin\TeacherController::class,
        'students'       => Admin\StudentController::class,
        'academic-years' => Admin\AcademicYearController::class,
        'faculties'      => Admin\FacultyController::class,
        'departments'    => Admin\DepartmentController::class,
        'groups'         => Admin\GroupController::class,
        'roles'          => Admin\RoleController::class,
    ];
    foreach ($resources as $uri => $controller) {
        $r->get("/{$uri}",            [$controller, 'index']);
        $r->get("/{$uri}/list",       [$controller, 'list']);
        $r->post("/{$uri}",           [$controller, 'store']);
        $r->get("/{$uri}/{id}/edit",  [$controller, 'edit']);
        $r->put("/{$uri}/{id}",       [$controller, 'update']);
        $r->delete("/{$uri}/{id}",    [$controller, 'destroy']);
    }
});

// =====================================================================
//  TEACHER
// =====================================================================
$router->group(['prefix' => '/teacher', 'middleware' => ['auth', 'role:teacher']], function ($r) {
    $r->get('/dashboard', [Teacher\DashboardController::class, 'index']);

    // Assignments CRUD
    $r->get('/assignments',           [Teacher\AssignmentController::class, 'index']);
    $r->get('/assignments/list',      [Teacher\AssignmentController::class, 'list']);
    $r->post('/assignments',          [Teacher\AssignmentController::class, 'store']);
    $r->get('/assignments/{id}/edit', [Teacher\AssignmentController::class, 'edit']);
    $r->put('/assignments/{id}',      [Teacher\AssignmentController::class, 'update']);
    $r->delete('/assignments/{id}',   [Teacher\AssignmentController::class, 'destroy']);

    // Submissions review + grading
    $r->get('/submissions',              [Teacher\SubmissionController::class, 'index']);
    $r->get('/submissions/list',         [Teacher\SubmissionController::class, 'list']);
    $r->get('/submissions/{id}',         [Teacher\SubmissionController::class, 'show']);
    $r->get('/submissions/{id}/download',[Teacher\SubmissionController::class, 'download']);
    $r->post('/submissions/{id}/grade',  [Teacher\SubmissionController::class, 'grade']);
});

// =====================================================================
//  STUDENT
// =====================================================================
$router->group(['prefix' => '/student', 'middleware' => ['auth', 'role:student']], function ($r) {
    $r->get('/dashboard', [Student\DashboardController::class, 'index']);

    $r->get('/assignments',          [Student\AssignmentController::class, 'index']);
    $r->get('/assignments/{id}',     [Student\AssignmentController::class, 'show']);
    $r->post('/assignments/{id}/submit', [Student\SubmissionController::class, 'submit']);

    $r->get('/submissions',          [Student\SubmissionController::class, 'index']);
    $r->get('/submissions/{id}',     [Student\SubmissionController::class, 'show']);
    $r->get('/submissions/{id}/download', [Student\SubmissionController::class, 'download']);
});
