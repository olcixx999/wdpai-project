<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\People\StudentSummary;

interface StudentRepositoryInterface
{
    /**
     * @param string|null $search part of the student's or a guardian's name, or the student's e-mail
     * @param int|null $groupId only students actively enrolled in this group
     * @return list<StudentSummary> sorted by last name, then first name
     */
    public function search(?string $search = null, ?int $groupId = null): array;
}
