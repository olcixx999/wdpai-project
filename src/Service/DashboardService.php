<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Academics\Group;
use App\Domain\Scheduling\Lesson;
use App\Repository\GroupRepositoryInterface;
use App\Repository\LessonRepositoryInterface;
use DateTimeImmutable;

/**
 * Collects the numbers and lists shown on the secretary's dashboard.
 *
 * Groups and lessons come from the database. Payments do not exist yet, so the
 * overdue list is fixed sample data (synthetic names) until the billing module.
 */
final class DashboardService
{
    public function __construct(
        private readonly GroupRepositoryInterface $groups,
        private readonly PaymentReviewService $reviews,
        private readonly LessonRepositoryInterface $lessons,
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
     * Sample data until the billing module exists. Amounts are integer cents.
     * Due dates are counted back from $today, so the "days overdue" always match.
     *
     * @return list<array{payer: string, students: string, amountCents: int, dueDate: DateTimeImmutable, daysOverdue: int}>
     */
    public function overduePayments(DateTimeImmutable $today): array
    {
        $rows = [
            ['payer' => 'Ewa Testowa', 'students' => 'Kasia i Tomek Testowi', 'amountCents' => 70000, 'daysOverdue' => 14],
            ['payer' => 'Halina Przykładowa', 'students' => 'Zosia Przykładowa', 'amountCents' => 35000, 'daysOverdue' => 9],
            ['payer' => 'Marek Dorosły', 'students' => 'Marek Dorosły', 'amountCents' => 32000, 'daysOverdue' => 3],
        ];

        return array_map(
            static fn (array $row): array => [...$row, 'dueDate' => $today->modify("-{$row['daysOverdue']} days")],
            $rows,
        );
    }

    /** Same queue as the "Płatności do sprawdzenia" page, so the numbers always agree. */
    public function paymentsToReview(DateTimeImmutable $today): int
    {
        return count($this->reviews->pending($today));
    }
}
