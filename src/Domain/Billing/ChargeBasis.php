<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use DateTimeImmutable;

/** Everything needed to bill one student in one group for one month. */
final class ChargeBasis
{
    /** @param list<BillableLesson> $lessons every held or planned (not cancelled) lesson of the group in the month */
    public function __construct(
        public readonly int $studentId,
        public readonly string $studentName,
        public readonly int $groupId,
        public readonly string $groupName,
        public readonly int $billingProfileId,
        public readonly DateTimeImmutable $enrolledOn,
        public readonly ?DateTimeImmutable $leftOn,
        public readonly Money $unitPrice,
        public readonly int $discountPercent,
        public readonly array $lessons,
    ) {
    }

    /** Enrolled on that day: from enrolled_on to left_on, both days included. */
    public function wasEnrolledOn(DateTimeImmutable $day): bool
    {
        $date = $day->format('Y-m-d');

        return $date >= $this->enrolledOn->format('Y-m-d')
            && ($this->leftOn === null || $date <= $this->leftOn->format('Y-m-d'));
    }
}
