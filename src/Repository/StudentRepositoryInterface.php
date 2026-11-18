<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\People\StudentSummary;
use DateTimeImmutable;

interface StudentRepositoryInterface
{
    /**
     * @param string|null $search part of the student's or a guardian's name, or the student's e-mail
     * @param int|null $groupId only students actively enrolled in this group
     * @return list<StudentSummary> sorted by last name, then first name
     */
    public function search(?string $search = null, ?int $groupId = null): array;

    /** Makes an existing person a student who pays through the given billing profile. */
    public function add(int $personId, int $billingProfileId, DateTimeImmutable $enrolledAt): void;

    public function addGuardian(int $studentId, int $guardianId, string $relation, DateTimeImmutable $validFrom): void;
}
