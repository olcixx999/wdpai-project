<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Billing\BillingPeriod;
use App\Domain\Billing\ChargeBasis;
use App\Domain\Billing\ChargeLine;
use App\Domain\Billing\ChargeProposal;
use App\Domain\Billing\OverdueBalance;
use DateTimeImmutable;

interface ChargeRepositoryInterface
{
    /**
     * One basis per enrolment that overlaps the month, in groups that have a price:
     * the student, payer, price, family discount and every not-cancelled lesson of the
     * group in the month with the student's billable flag (null = no attendance).
     *
     * @return list<ChargeBasis>
     */
    public function basesFor(BillingPeriod $period): array;

    /** @return list<string> names of groups with students in the month but no price for it */
    public function groupsWithoutTariff(BillingPeriod $period): array;

    /** @return list<string> "studentId:groupId" of charges already saved for the month */
    public function existingKeys(BillingPeriod $period): array;

    /** Saves a charge; false when it already existed (billing a month twice adds nothing). */
    public function insert(ChargeProposal $proposal): bool;

    /** @return list<ChargeLine> */
    public function forPeriod(BillingPeriod $period): array;

    /** @return list<OverdueBalance> payers with overdue charges, the oldest debt first */
    public function overdue(DateTimeImmutable $today): array;
}
