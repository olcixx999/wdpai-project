<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\People\NewPerson;

interface PersonRepositoryInterface
{
    /** Case-insensitive, like the unique index on lower(email). */
    public function findIdByEmail(string $email): ?int;

    /** @return int the new person's id */
    public function create(NewPerson $person): int;
}
