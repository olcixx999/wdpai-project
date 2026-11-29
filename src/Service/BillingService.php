<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Billing\AttendanceMissingException;
use App\Domain\Billing\BillingNotReadyException;
use App\Domain\Billing\BillingPeriod;
use App\Domain\Billing\BillingRun;
use App\Domain\Billing\MonthlyChargeCalculator;
use App\Infrastructure\Database;
use App\Repository\AuditLogInterface;
use App\Repository\ChargeRepositoryInterface;
use DateTimeImmutable;

/**
 * Monthly billing: works out every student's charge for a finished month (preview),
 * then saves them all in one transaction (generate). Running it again for the same
 * month adds nothing: UNIQUE (student, group, month) in the database.
 */
final class BillingService
{
    public function __construct(
        private readonly Database $database,
        private readonly ChargeRepositoryInterface $charges,
        private readonly MonthlyChargeCalculator $calculator,
        private readonly AuditLogInterface $audit,
    ) {
    }

    public function preview(BillingPeriod $period, DateTimeImmutable $today): BillingRun
    {
        $blockers = [];
        if (!$period->isOver($today)) {
            $blockers[] = 'Miesiąc jeszcze trwa. Opłaty nalicza się po jego zakończeniu.';
        }
        foreach ($this->charges->groupsWithoutTariff($period) as $groupName) {
            $blockers[] = "{$groupName}: brak cennika na ten miesiąc.";
        }

        $existing = array_flip($this->charges->existingKeys($period));
        $proposals = [];
        $unmarkedByGroup = [];

        foreach ($this->charges->basesFor($period) as $basis) {
            if (isset($existing["{$basis->studentId}:{$basis->groupId}"])) {
                continue;
            }
            try {
                $proposal = $this->calculator->calculate($basis, $period);
            } catch (AttendanceMissingException $missing) {
                // Every student of the group misses the same lessons, so keep the largest count.
                $unmarkedByGroup[$basis->groupName] = max($unmarkedByGroup[$basis->groupName] ?? 0, $missing->unmarkedLessons);
                continue;
            }
            if ($proposal !== null) {
                $proposals[] = $proposal;
            }
        }

        foreach ($unmarkedByGroup as $groupName => $count) {
            $blockers[] = "{$groupName}: zajęcia bez obecności ({$count}).";
        }

        return new BillingRun($period, $proposals, count($existing), $blockers);
    }

    /**
     * @return int how many charges were saved
     * @throws BillingNotReadyException
     */
    public function generate(BillingPeriod $period, DateTimeImmutable $today, ?int $actorUserId): int
    {
        $run = $this->preview($period, $today);

        if ($run->blockers !== []) {
            throw new BillingNotReadyException(implode(' ', $run->blockers));
        }
        if ($run->proposals === []) {
            throw new BillingNotReadyException('Ten miesiąc jest już rozliczony.');
        }

        return $this->database->transaction(function () use ($run, $actorUserId): int {
            $saved = 0;
            foreach ($run->proposals as $proposal) {
                $saved += $this->charges->insert($proposal) ? 1 : 0;
            }
            $this->audit->record($actorUserId, 'charges_generated', details: [
                'period' => $run->period->key(),
                'charges' => $saved,
                'total_cents' => $run->totalCents(),
            ]);

            return $saved;
        });
    }
}
