<?php

declare(strict_types=1);

namespace App\Domain\Billing;

/** What billing a month would do: the new charges, and the reasons it cannot run yet. */
final class BillingRun
{
    /**
     * @param list<ChargeProposal> $proposals charges not saved yet
     * @param list<string> $blockers why the month cannot be billed (empty = it can)
     */
    public function __construct(
        public readonly BillingPeriod $period,
        public readonly array $proposals,
        public readonly int $alreadyBilled,
        public readonly array $blockers,
    ) {
    }

    public function canGenerate(): bool
    {
        return $this->blockers === [] && $this->proposals !== [];
    }

    public function totalCents(): int
    {
        return Money::sum(array_map(static fn (ChargeProposal $proposal): Money => $proposal->amount, $this->proposals))->cents;
    }
}
