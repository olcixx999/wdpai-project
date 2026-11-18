<?php

declare(strict_types=1);

use App\Core\Routing\Router;
use App\Http\Controller\DefaultController;
use App\Http\Controller\GroupController;
use App\Http\Controller\PaymentController;
use App\Http\Controller\SecurityController;
use App\Http\Controller\StudentController;

return static function (Router $router): void {
    $router->get('/', DefaultController::class, 'index');
    $router->get('/students', StudentController::class, 'index');
    $router->get('/students/new', StudentController::class, 'create');
    $router->post('/students', StudentController::class, 'store');
    $router->get('/groups', GroupController::class, 'index');
    $router->get('/groups/{id}', GroupController::class, 'show');
    $router->get('/payments/review', PaymentController::class, 'review');
    $router->get('/login', SecurityController::class, 'login');
    $router->post('/login', SecurityController::class, 'authenticate');
};
