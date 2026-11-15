<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Academics\Group;
use App\Repository\GroupRepositoryInterface;
use DateTimeImmutable;

/**
 * Collects the numbers and lists shown on the secretary's dashboard.
 *
 * Group statistics already come from the group repository. Lessons and payments
 * do not exist in the database yet, so those lists are fixed sample data
 * (synthetic names) until the scheduling and billing modules replace them.
 */
final class DashboardService
{
    public function __construct(
        private readonly GroupRepositoryInterface $groups,
        private readonly PaymentReviewService $reviews,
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

    /**
     * Sample data until the scheduling module exists.
     *
     * @return list<array{start: string, end: string, groupId: int, group: string, level: string, room: string, teacher: string}>
     */
    public function todaysLessons(): array
    {
        return [
            ['start' => '16:00', 'end' => '16:45', 'groupId' => 1, 'group' => 'Angielski A1 – dzieci', 'level' => 'A1', 'room' => 'Sala 1', 'teacher' => 'Anna Testowa'],
            ['start' => '17:00', 'end' => '18:30', 'groupId' => 2, 'group' => 'Angielski B1 – młodzież', 'level' => 'B1', 'room' => 'Sala 2', 'teacher' => 'Jan Przykładowy'],
            ['start' => '18:00', 'end' => '19:30', 'groupId' => 3, 'group' => 'Niemiecki A2 – dorośli', 'level' => 'A2', 'room' => 'Sala 3', 'teacher' => 'Ewa Fikcyjna'],
        ];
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
