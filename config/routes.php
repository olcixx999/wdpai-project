<?php

declare(strict_types=1);

use App\Core\Routing\Router;
use App\Http\Controller\DefaultController;
use App\Http\Controller\GroupController;

return static function (Router $router): void {
    $router->get('/', DefaultController::class, 'index');
    $router->get('/groups', GroupController::class, 'index');
    $router->get('/groups/{id}', GroupController::class, 'show');
};
