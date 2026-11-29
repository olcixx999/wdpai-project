<?php

declare(strict_types=1);

// Single entry point: nginx sends every request that is not a static file here.
// Request flow: index.php → Router → Controller → View → Response.

use App\Core\Config;
use App\Core\Container;
use App\Core\ErrorHandler;
use App\Core\Flash;
use App\Core\Formatter;
use App\Core\Http\Request;
use App\Core\Routing\Router;
use App\Core\Session;
use App\Core\View;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Navigation;
use App\Repository\AttendanceRepositoryInterface;
use App\Repository\AuditLogInterface;
use App\Repository\BillingProfileRepositoryInterface;
use App\Repository\ChargeRepositoryInterface;
use App\Repository\GroupRepositoryInterface;
use App\Repository\LessonRepositoryInterface;
use App\Repository\PdoAttendanceRepository;
use App\Repository\PdoAuditLog;
use App\Repository\PdoBillingProfileRepository;
use App\Repository\PdoChargeRepository;
use App\Repository\PdoGroupRepository;
use App\Repository\PdoLessonRepository;
use App\Repository\PdoPersonRepository;
use App\Repository\PdoRoomRepository;
use App\Repository\PdoStudentRepository;
use App\Repository\PdoUserRepository;
use App\Repository\PersonRepositoryInterface;
use App\Repository\RoomRepositoryInterface;
use App\Repository\StudentRepositoryInterface;
use App\Repository\UserRepositoryInterface;
use App\Service\AuthService;

$root = dirname(__DIR__);

// The school works in Polish time; dates like "today" and due dates depend on it.
date_default_timezone_set('Europe/Warsaw');

require $root . '/vendor/autoload.php';

$container = new Container();
$container->set(Container::class, static fn (): Container => $container);
$container->set(Config::class, static fn (): Config => Config::fromEnvironment());
$container->set(View::class, static fn (): View => new View($root . '/templates'));
$container->set(GroupRepositoryInterface::class, static fn (): GroupRepositoryInterface => $container->get(PdoGroupRepository::class));
$container->set(LessonRepositoryInterface::class, static fn (): LessonRepositoryInterface => $container->get(PdoLessonRepository::class));
$container->set(RoomRepositoryInterface::class, static fn (): RoomRepositoryInterface => $container->get(PdoRoomRepository::class));
$container->set(StudentRepositoryInterface::class, static fn (): StudentRepositoryInterface => $container->get(PdoStudentRepository::class));
$container->set(PersonRepositoryInterface::class, static fn (): PersonRepositoryInterface => $container->get(PdoPersonRepository::class));
$container->set(UserRepositoryInterface::class, static fn (): UserRepositoryInterface => $container->get(PdoUserRepository::class));
$container->set(AttendanceRepositoryInterface::class, static fn (): AttendanceRepositoryInterface => $container->get(PdoAttendanceRepository::class));
$container->set(AuditLogInterface::class, static fn (): AuditLogInterface => $container->get(PdoAuditLog::class));
$container->set(ChargeRepositoryInterface::class, static fn (): ChargeRepositoryInterface => $container->get(PdoChargeRepository::class));
$container->set(BillingProfileRepositoryInterface::class, static fn (): BillingProfileRepositoryInterface => $container->get(PdoBillingProfileRepository::class));

$router = $container->get(Router::class);
(require $root . '/config/routes.php')($router);
$router->addMiddleware($container->get(AuthMiddleware::class));
$router->addMiddleware($container->get(RoleMiddleware::class));

$container->get(Session::class)->start();

$request = Request::fromGlobals();
$container->get(View::class)->share('currentPath', $request->path());
// One "now" for the whole request, so every template compares lessons with the same moment.
$container->get(View::class)->share('now', new DateTimeImmutable());
$container->get(View::class)->share('format', $container->get(Formatter::class));
$container->get(View::class)->share('flash', $container->get(Flash::class));
$container->get(View::class)->share('auth', $container->get(AuthService::class));
$container->get(View::class)->share('navigation', $container->get(Navigation::class));

try {
    $response = $router->dispatch($request);
} catch (Throwable $exception) {
    $response = $container->get(ErrorHandler::class)->handle($exception, $request);
}

$response->send();
