<?php

declare(strict_types=1);

namespace App\Repository;

interface BillingProfileRepositoryInterface
{
    /** The profile this person already pays through, e.g. a parent's family profile. */
    public function findIdByPayer(int $payerPersonId): ?int;

    /** @return int the new profile's id */
    public function create(string $name, int $payerPersonId, ?string $email): int;
}
