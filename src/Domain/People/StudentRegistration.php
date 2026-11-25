<?php

declare(strict_types=1);

namespace App\Domain\People;

/** Everything needed to register a student: the student, an optional guardian, and the group. */
final class StudentRegistration
{
    public function __construct(
        public readonly NewPerson $student,
        public readonly int $groupId,
        public readonly ?NewPerson $guardian = null,
        /** one of guardianship.relation: mother, father, legal_guardian, other */
        public readonly ?string $relation = null,
        /** a guardian chosen in the live search: link to this person instead of creating one */
        public readonly ?int $existingGuardianId = null,
    ) {
    }
}
