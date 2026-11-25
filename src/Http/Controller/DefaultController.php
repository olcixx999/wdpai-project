<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Domain\Auth\Role;
use App\Service\AuthService;
use App\Service\DashboardService;
use DateTimeImmutable;

/**
 * GET / — the start page after login. Staff get the school dashboard; teachers, parents
 * and students must not see school-wide data, so they get their own start page.
 */
final class DefaultController extends AppController
{
    public function __construct(
        View $view,
        private readonly DashboardService $dashboard,
        private readonly AuthService $auth,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        $user = $this->auth->user();

        if ($user === null || !$user->hasAnyRole(Role::Admin, Role::Secretary)) {
            return $this->render('portal', ['pageTitle' => 'Start', 'user' => $user]);
        }

        $today = new DateTimeImmutable('today');
        $overdue = $this->dashboard->overduePayments($today);

        return $this->render('dashboard', [
            'pageTitle' => 'Pulpit',
            'today' => $today,
            'stats' => $this->dashboard->groupStats(),
            'lessons' => $this->dashboard->todaysLessons($today),
            'overdue' => $overdue,
            'overdueTotalCents' => array_sum(array_column($overdue, 'amountCents')),
            'toReview' => $this->dashboard->paymentsToReview($today),
        ]);
    }
}
