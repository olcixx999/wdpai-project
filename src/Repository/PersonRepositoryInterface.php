<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\People\GuardianMatch;
use App\Domain\People\NewPerson;

interface PersonRepositoryInterface
{
    /** Case-insensitive, like the unique index on lower(email). */
    public function findIdByEmail(string $email): ?int;

    public function exists(int $id): bool;

    /** @return int the new person's id */
    public function create(NewPerson $person): int;

    /**
     * People who are currently someone's guardian, matched by e-mail, name or phone digits.
     *
     * @return list<GuardianMatch>
     */
    public function searchGuardians(string $text, int $limit): array;
}
