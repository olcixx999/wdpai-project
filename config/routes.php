<?php

declare(strict_types=1);

use App\Core\Routing\Router;
use App\Http\Controller\DefaultController;

return static function (Router $router): void {
    $router->get('/', DefaultController::class, 'index');
};
