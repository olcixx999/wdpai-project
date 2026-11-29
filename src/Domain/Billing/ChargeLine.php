<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use DateTimeImmutable;

/** A saved charge with the names needed to show it. Amounts in grosze. */
final class ChargeLine
{
    public function __construct(
        public readonly int $id,
        public readonly string $reference,
        public readonly int $studentId,
        public readonly string $studentName,
        public readonly int $groupId,
        public readonly string $groupName,
        public readonly string $payerName,
        public readonly int $lessonsBilled,
        public readonly int $unitPriceCents,
        public readonly int $discountCents,
        public readonly int $amountCents,
        public readonly DateTimeImmutable $dueDate,
    ) {
    }
}
