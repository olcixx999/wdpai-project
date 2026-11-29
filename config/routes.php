<?php

declare(strict_types=1);

use App\Core\Routing\Router;
use App\Domain\Auth\Role;
use App\Http\Controller\Api\GuardianSearchController;
use App\Http\Controller\AttendanceController;
use App\Http\Controller\BillingController;
use App\Http\Controller\DefaultController;
use App\Http\Controller\GroupController;
use App\Http\Controller\LessonController;
use App\Http\Controller\PaymentController;
use App\Http\Controller\SecurityController;
use App\Http\Controller\StudentController;

// Every route needs a logged-in user unless it is marked ->public().
// ->allow(...) limits a route to these roles (403 for everyone else).
return static function (Router $router): void {
    $staff = [Role::Admin, Role::Secretary];
    $staffAndTeachers = [...$staff, Role::Teacher];

    $router->get('/login', SecurityController::class, 'login')->public();
    $router->post('/login', SecurityController::class, 'authenticate')->public();
    $router->post('/logout', SecurityController::class, 'logout');

    // Any logged-in user: staff see the dashboard, others a short start page.
    $router->get('/', DefaultController::class, 'index');

    $router->get('/students', StudentController::class, 'index')->allow(...$staff);
    $router->get('/students/new', StudentController::class, 'create')->allow(...$staff);
    $router->post('/students', StudentController::class, 'store')->allow(...$staff);
    $router->get('/groups', GroupController::class, 'index')->allow(...$staff);
    $router->get('/groups/{id}', GroupController::class, 'show')->allow(...$staff);
    $router->get('/lessons/{id}/edit', LessonController::class, 'edit')->allow(...$staff);
    $router->post('/lessons/{id}/move', LessonController::class, 'move')->allow(...$staff);
    $router->post('/lessons/{id}/cancel', LessonController::class, 'cancel')->allow(...$staff);
    $router->post('/lessons/{id}/restore', LessonController::class, 'restore')->allow(...$staff);
    // Teachers pass the route check; AttendanceService then allows only their own lessons.
    $router->get('/lessons/{id}/attendance', AttendanceController::class, 'edit')->allow(...$staffAndTeachers);
    $router->post('/lessons/{id}/attendance', AttendanceController::class, 'store')->allow(...$staffAndTeachers);
    $router->get('/billing', BillingController::class, 'index')->allow(...$staff);
    $router->post('/billing/generate', BillingController::class, 'generate')->allow(...$staff);
    $router->get('/payments/review', PaymentController::class, 'review')->allow(...$staff);

    // JSON endpoints for fetch() (lab 11). Same permission rules as pages: 401 / 403 as JSON.
    $router->get('/api/guardians', GuardianSearchController::class, 'search')->allow(...$staff);
};
