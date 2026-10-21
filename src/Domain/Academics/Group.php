<?php

declare(strict_types=1);

namespace App\Domain\Academics;

use InvalidArgumentException;

/** A class group, e.g. "Angielski B1 – wtorek". */
final class Group
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $language,
        public readonly string $level,
        public readonly string $teacherName,
        public readonly string $schedule,
        public readonly int $studentCount,
        public readonly int $capacity,
    ) {
        if ($capacity < 1 || $studentCount < 0 || $studentCount > $capacity) {
            throw new InvalidArgumentException('Student count must be between 0 and the group capacity.');
        }
    }

    public function freeSeats(): int
    {
        return $this->capacity - $this->studentCount;
    }
}
