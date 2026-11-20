<?php

declare(strict_types=1);

namespace App\Service;

final class RegistrationResult
{
    public function __construct(
        public readonly int $studentId,
        /** true when the guardian already existed and the child was linked to that record */
        public readonly bool $guardianReused,
    ) {
    }
}
