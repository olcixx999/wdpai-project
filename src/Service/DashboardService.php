<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Academics\Group;
use App\Domain\Billing\OverdueBalance;
use App\Domain\Scheduling\Lesson;
use App\Repository\ChargeRepositoryInterface;
use App\Repository\GroupRepositoryInterface;
use App\Repository\LessonRepositoryInterface;
use DateTimeImmutable;

/**
 * Collects the numbers and lists shown on the secretary's dashboard.
 *
 * Groups, lessons and overdue charges come from the database. The review queue is
 * still sample data until the bank import and allocator exist.
 */
final class DashboardService
{
    public function __construct(
        private readonly GroupRepositoryInterface $groups,
        private readonly PaymentReviewService $reviews,
        private readonly LessonRepositoryInterface $lessons,
        private readonly ChargeRepositoryInterface $charges,
    ) {
    }

    /** @return array{groups: int, students: int} */
    public function groupStats(): array
    {
        $groups = $this->groups->search();

        return [
            'groups' => count($groups),
            'students' => array_sum(array_map(static fn (Group $group): int => $group->studentCount, $groups)),
        ];
    }

    /** @return list<Lesson> today's lessons from the database, cancelled ones included (shown as such) */
    public function todaysLessons(DateTimeImmutable $today): array
    {
        return $this->lessons->onDay($today);
    }

    /**
     * Payers with charges past their due date (from the v_billing_profile_balance view).
     *
     * @return list<array{payer: string, students: string, amountCents: int, dueDate: DateTimeImmutable, daysOverdue: int}>
     */
    public function overduePayments(DateTimeImmutable $today): array
    {
        return array_map(
            static fn (OverdueBalance $balance): array => [
                'payer' => $balance->payerName,
                'students' => implode(', ', $balance->studentNames),
                'amountCents' => $balance->overdueCents,
                'dueDate' => $balance->oldestDueDate,
                'daysOverdue' => (int) $balance->oldestDueDate->diff($today)->days,
            ],
            $this->charges->overdue($today),
        );
    }

    /** Same queue as the "Płatności do sprawdzenia" page, so the numbers always agree. */
    public function paymentsToReview(DateTimeImmutable $today): int
    {
        return count($this->reviews->pending($today));
    }
}
