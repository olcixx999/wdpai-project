<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Service\DashboardService;
use DateTimeImmutable;

/** GET / — the secretary's dashboard ("Pulpit"). */
final class DefaultController extends AppController
{
    public function __construct(
        View $view,
        private readonly DashboardService $dashboard,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        $today = new DateTimeImmutable('today');
        $overdue = $this->dashboard->overduePayments($today);

        return $this->render('dashboard', [
            'pageTitle' => 'Pulpit',
            'today' => $today,
            'stats' => $this->dashboard->groupStats(),
            'lessons' => $this->dashboard->todaysLessons(),
            'overdue' => $overdue,
            'overdueTotalCents' => array_sum(array_column($overdue, 'amountCents')),
            'toReview' => $this->dashboard->paymentsToReview($today),
        ]);
    }
}
