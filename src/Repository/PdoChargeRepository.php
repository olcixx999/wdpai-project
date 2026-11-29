<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Billing\BillableLesson;
use App\Domain\Billing\BillingPeriod;
use App\Domain\Billing\ChargeBasis;
use App\Domain\Billing\ChargeLine;
use App\Domain\Billing\ChargeProposal;
use App\Domain\Billing\Money;
use App\Domain\Billing\OverdueBalance;
use DateTimeImmutable;
use DateTimeZone;

final class PdoChargeRepository extends PdoRepository implements ChargeRepositoryInterface
{
    /**
     * Enrolments overlapping the month, with the price valid in it: the newest tariff that
     * started on or before the month's last day (a mid-year price change applies from the
     * month it starts in).
     */
    private const ENROLMENTS = <<<'SQL'
        FROM enrollment e
        JOIN study_group g ON g.id = e.group_id
        JOIN student s ON s.person_id = e.student_id
        JOIN person p ON p.id = s.person_id
        JOIN billing_profile bp ON bp.id = s.billing_profile_id
        LEFT JOIN LATERAL (
            SELECT t.price_per_lesson_cents
            FROM tariff t
            WHERE t.group_id = e.group_id AND t.valid_from <= :last_day
            ORDER BY t.valid_from DESC
            LIMIT 1
        ) price ON true
        WHERE e.enrolled_on <= :last_day AND (e.left_on IS NULL OR e.left_on >= :first_day)
        SQL;

    public function basesFor(BillingPeriod $period): array
    {
        $enrolments = $this->fetchAll(
            'SELECT e.id, e.student_id, p.first_name || \' \' || p.last_name AS student_name,
                    e.group_id, g.name AS group_name, bp.id AS billing_profile_id, bp.discount_percent,
                    e.enrolled_on, e.left_on, price.price_per_lesson_cents
             ' . self::ENROLMENTS . ' AND price.price_per_lesson_cents IS NOT NULL
             ORDER BY lower(p.last_name), lower(p.first_name), g.name',
            $this->monthParams($period),
        );

        $lessons = $this->lessonsByEnrolment($period);

        return array_map(
            static fn (array $row): ChargeBasis => new ChargeBasis(
                studentId: (int) $row['student_id'],
                studentName: $row['student_name'],
                groupId: (int) $row['group_id'],
                groupName: $row['group_name'],
                billingProfileId: (int) $row['billing_profile_id'],
                enrolledOn: new DateTimeImmutable($row['enrolled_on']),
                leftOn: $row['left_on'] === null ? null : new DateTimeImmutable($row['left_on']),
                unitPrice: Money::ofCents((int) $row['price_per_lesson_cents']),
                discountPercent: (int) $row['discount_percent'],
                lessons: $lessons[(int) $row['id']] ?? [],
            ),
            $enrolments,
        );
    }

    public function groupsWithoutTariff(BillingPeriod $period): array
    {
        $rows = $this->fetchAll(
            'SELECT DISTINCT g.name ' . self::ENROLMENTS . ' AND price.price_per_lesson_cents IS NULL ORDER BY g.name',
            $this->monthParams($period),
        );

        return array_column($rows, 'name');
    }

    public function existingKeys(BillingPeriod $period): array
    {
        $rows = $this->fetchAll(
            "SELECT student_id || ':' || group_id AS key FROM charge WHERE period = :period",
            ['period' => $period->firstDay->format('Y-m-d')],
        );

        return array_column($rows, 'key');
    }

    public function insert(ChargeProposal $proposal): bool
    {
        $statement = $this->pdo()->prepare(
            'INSERT INTO charge (billing_profile_id, student_id, group_id, period, lessons_billed,
                                 unit_price_cents, discount_cents, amount_cents, due_date)
             VALUES (:billing_profile_id, :student_id, :group_id, :period, :lessons_billed,
                     :unit_price_cents, :discount_cents, :amount_cents, :due_date)
             ON CONFLICT (student_id, group_id, period) DO NOTHING',
        );
        $statement->execute([
            'billing_profile_id' => $proposal->basis->billingProfileId,
            'student_id' => $proposal->basis->studentId,
            'group_id' => $proposal->basis->groupId,
            'period' => $proposal->period->firstDay->format('Y-m-d'),
            'lessons_billed' => $proposal->lessonsBilled,
            'unit_price_cents' => $proposal->basis->unitPrice->cents,
            'discount_cents' => $proposal->discount->cents,
            'amount_cents' => $proposal->amount->cents,
            'due_date' => $proposal->dueDate->format('Y-m-d'),
        ]);

        return $statement->rowCount() === 1;
    }

    public function forPeriod(BillingPeriod $period): array
    {
        $rows = $this->fetchAll(
            "SELECT c.id, c.reference, c.student_id, p.first_name || ' ' || p.last_name AS student_name,
                    c.group_id, g.name AS group_name, bp.name AS payer_name, c.lessons_billed,
                    c.unit_price_cents, c.discount_cents, c.amount_cents, c.due_date
             FROM charge c
             JOIN person p ON p.id = c.student_id
             JOIN study_group g ON g.id = c.group_id
             JOIN billing_profile bp ON bp.id = c.billing_profile_id
             WHERE c.period = :period
             ORDER BY bp.name, lower(p.last_name), lower(p.first_name), g.name",
            ['period' => $period->firstDay->format('Y-m-d')],
        );

        return array_map(
            static fn (array $row): ChargeLine => new ChargeLine(
                id: (int) $row['id'],
                reference: $row['reference'],
                studentId: (int) $row['student_id'],
                studentName: $row['student_name'],
                groupId: (int) $row['group_id'],
                groupName: $row['group_name'],
                payerName: $row['payer_name'],
                lessonsBilled: (int) $row['lessons_billed'],
                unitPriceCents: (int) $row['unit_price_cents'],
                discountCents: (int) $row['discount_cents'],
                amountCents: (int) $row['amount_cents'],
                dueDate: new DateTimeImmutable($row['due_date']),
            ),
            $rows,
        );
    }

    public function overdue(DateTimeImmutable $today): array
    {
        // The totals come from the view; the student names are added for the dashboard.
        $rows = $this->fetchAll(
            "SELECT b.billing_profile_id, b.billing_profile_name, b.overdue_cents, b.oldest_overdue_on,
                    (SELECT json_agg(DISTINCT p.first_name || ' ' || p.last_name)
                     FROM charge c JOIN person p ON p.id = c.student_id
                     WHERE c.billing_profile_id = b.billing_profile_id AND c.due_date < :today) AS students
             FROM v_billing_profile_balance b
             WHERE b.overdue_cents > 0
             ORDER BY b.oldest_overdue_on, b.billing_profile_name",
            ['today' => $today->format('Y-m-d')],
        );

        return array_map(
            static fn (array $row): OverdueBalance => new OverdueBalance(
                billingProfileId: (int) $row['billing_profile_id'],
                payerName: $row['billing_profile_name'],
                studentNames: json_decode($row['students'], true, flags: JSON_THROW_ON_ERROR),
                overdueCents: (int) $row['overdue_cents'],
                oldestDueDate: new DateTimeImmutable($row['oldest_overdue_on']),
            ),
            $rows,
        );
    }

    /**
     * Every not-cancelled lesson of each enrolment's group in the month, with the student's
     * billable flag. One query for all students (no query per student).
     *
     * @return array<int, list<BillableLesson>> enrolment id => lessons
     */
    private function lessonsByEnrolment(BillingPeriod $period): array
    {
        $rows = $this->fetchAll(
            "SELECT e.id AS enrolment_id, l.starts_at, st.billable
             FROM enrollment e
             JOIN lesson l ON l.group_id = e.group_id AND l.status <> 'cancelled'
             LEFT JOIN attendance a ON a.lesson_id = l.id AND a.student_id = e.student_id
             LEFT JOIN attendance_status st ON st.code = a.status_code
             WHERE e.enrolled_on <= :last_day AND (e.left_on IS NULL OR e.left_on >= :first_day)
               AND l.starts_at >= :from AND l.starts_at < :to
             ORDER BY l.starts_at",
            [
                ...$this->monthParams($period),
                'from' => $period->firstDay->format(DATE_ATOM),
                'to' => $period->next()->firstDay->format(DATE_ATOM),
            ],
        );

        $local = new DateTimeZone(date_default_timezone_get());
        $lessons = [];
        foreach ($rows as $row) {
            $lessons[(int) $row['enrolment_id']][] = new BillableLesson(
                (new DateTimeImmutable($row['starts_at']))->setTimezone($local),
                $row['billable'] === null ? null : (bool) $row['billable'],
            );
        }

        return $lessons;
    }

    /** @return array{first_day: string, last_day: string} */
    private function monthParams(BillingPeriod $period): array
    {
        return ['first_day' => $period->firstDay->format('Y-m-d'), 'last_day' => $period->lastDay()->format('Y-m-d')];
    }
}
