<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

/**
 * One row of `attendance_status`. Kept as a table, not an enum, because `billable`
 * is data the school may change (billing and teacher pay read it from the database).
 */
final class AttendanceStatus
{
    public function __construct(
        public readonly string $code,
        public readonly string $label,
        public readonly bool $billable,
    ) {
    }
}
