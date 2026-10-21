<?php

declare(strict_types=1);

use App\Core\Routing\Router;
use App\Http\Controller\HomeController;

return static function (Router $router): void {
    $router->get('/', HomeController::class, 'index');
};
