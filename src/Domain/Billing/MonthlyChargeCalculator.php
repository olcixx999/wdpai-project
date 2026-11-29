<?php

declare(strict_types=1);

namespace App\Domain\Billing;

/**
 * Works out one student's charge for one group and month. Pure: no database, no clock,
 * so every rule below is covered by unit tests.
 *
 * Rules:
 *  1. Only lessons in the billed month and on days the student was enrolled count
 *     (proration: a late joiner or a leaver pays only for their part of the month).
 *  2. Of those, a lesson is paid when its attendance status is billable (present, late,
 *     unexcused absence). An excused absence is free.
 *  3. A counted lesson without attendance stops billing: the month is not finished.
 *  4. amount = lessons × price − family discount (percent of the total, rounded to a grosz).
 *  5. Nothing to pay (no billable lessons, or a 100% discount) → no charge (null), never 0 zł.
 */
final class MonthlyChargeCalculator
{
    /** @throws AttendanceMissingException rule 3 */
    public function calculate(ChargeBasis $basis, BillingPeriod $period): ?ChargeProposal
    {
        $counted = array_filter(
            $basis->lessons,
            static fn (BillableLesson $lesson): bool => $period->contains($lesson->day) && $basis->wasEnrolledOn($lesson->day),
        );

        $unmarked = count(array_filter($counted, static fn (BillableLesson $lesson): bool => $lesson->billable === null));
        if ($unmarked > 0) {
            throw new AttendanceMissingException($unmarked);
        }

        $billed = count(array_filter($counted, static fn (BillableLesson $lesson): bool => $lesson->billable === true));
        if ($billed === 0) {
            return null;
        }

        $gross = $basis->unitPrice->multiply($billed);
        $discount = $gross->percent($basis->discountPercent);
        $amount = $gross->subtract($discount);
        if ($amount->isZero()) {
            return null;
        }

        return new ChargeProposal(
            basis: $basis,
            period: $period,
            lessonsBilled: $billed,
            discount: $discount,
            amount: $amount,
            dueDate: $period->dueDate(),
        );
    }
}
