<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

/** "Every Monday 16:00–16:45 in Sala 1" — the weekly plan of a group. */
final class ScheduleRule
{
    public function __construct(
        public readonly int $id,
        /** ISO weekday: 1 = Monday ... 7 = Sunday */
        public readonly int $weekday,
        /** "16:00" */
        public readonly string $startsAt,
        public readonly string $endsAt,
        public readonly string $roomName,
    ) {
    }
}
