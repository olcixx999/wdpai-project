<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

use App\Domain\People\HasPersonName;

/** A student expected at a lesson and their status (null = not marked yet). */
final class AttendanceEntry
{
    use HasPersonName;

    public function __construct(
        public readonly int $studentId,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly ?string $statusCode,
    ) {
    }
}
