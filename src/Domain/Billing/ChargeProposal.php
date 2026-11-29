<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use DateTimeImmutable;

/** A charge the calculator worked out, before it is saved. */
final class ChargeProposal
{
    public function __construct(
        public readonly ChargeBasis $basis,
        public readonly BillingPeriod $period,
        public readonly int $lessonsBilled,
        public readonly Money $discount,
        public readonly Money $amount,
        public readonly DateTimeImmutable $dueDate,
    ) {
    }
}
