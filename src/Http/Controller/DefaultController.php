<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View;
use App\Domain\Auth\Role;
use App\Repository\LessonRepositoryInterface;
use App\Service\AuthService;
use App\Service\DashboardService;
use DateTimeImmutable;

/**
 * GET / — the start page after login. Staff get the school dashboard; a teacher gets only
 * their own lessons; parents and students must not see school-wide data either.
 */
final class DefaultController extends AppController
{
    public function __construct(
        View $view,
        private readonly DashboardService $dashboard,
        private readonly AuthService $auth,
        private readonly LessonRepositoryInterface $lessons,
    ) {
        parent::__construct($view);
    }

    public function index(Request $request): Response
    {
        $user = $this->auth->user();

        $today = new DateTimeImmutable('today');

        if ($user !== null && !$user->isStaff() && $user->hasAnyRole(Role::Teacher)) {
            return $this->render('teacher-home', [
                'pageTitle' => 'Moje zajęcia',
                'user' => $user,
                'today' => $today,
                // The teacher's own person id from the session identity, never from the URL.
                'lessons' => $this->lessons->onDay($today, $user->personId),
                'awaiting' => $this->lessons->awaitingAttendance($user->personId, new DateTimeImmutable(), 10),
            ]);
        }

        if ($user === null || !$user->isStaff()) {
            return $this->render('portal', ['pageTitle' => 'Start', 'user' => $user]);
        }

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
