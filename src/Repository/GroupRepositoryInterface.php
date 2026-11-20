<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Academics\Group;
use DateTimeImmutable;

interface GroupRepositoryInterface
{
    /** @return list<Group> groups whose name, language or teacher contains $search */
    public function search(?string $search = null): array;

    public function find(int $id): ?Group;

    /**
     * Locks the group row until the current transaction ends and returns its free seats
     * (null when the group does not exist). Must be called inside a transaction.
     */
    public function lockFreeSeats(int $groupId): ?int;

    public function enroll(int $groupId, int $studentId, DateTimeImmutable $enrolledOn): void;
}
