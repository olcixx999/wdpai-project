<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use DateTimeImmutable;

/**
 * A lesson of the group in the billed month, seen from one student:
 * $billable is true/false from their attendance status, or null when nobody marked it.
 */
final class BillableLesson
{
    public function __construct(
        public readonly DateTimeImmutable $day,
        public readonly ?bool $billable,
    ) {
    }
}
