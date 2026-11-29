<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use DateTimeImmutable;

/** One payer with charges past their due date (read from v_billing_profile_balance). */
final class OverdueBalance
{
    /** @param list<string> $studentNames students whose charges are overdue */
    public function __construct(
        public readonly int $billingProfileId,
        public readonly string $payerName,
        public readonly array $studentNames,
        public readonly int $overdueCents,
        public readonly DateTimeImmutable $oldestDueDate,
    ) {
    }
}
