<?php

declare(strict_types=1);

namespace App\Domain\Academics;

use DateTimeImmutable;
use InvalidArgumentException;

/** A class group, e.g. "Angielski B1 – młodzież", with its current number of students. */
final class Group
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $language,
        public readonly string $level,
        /** null when the teacher left (study_group.teacher_id is ON DELETE SET NULL) */
        public readonly ?string $teacherName,
        public readonly DateTimeImmutable $startsOn,
        public readonly DateTimeImmutable $endsOn,
        public readonly int $studentCount,
        public readonly int $capacity,
    ) {
        if ($capacity < 1 || $studentCount < 0) {
            throw new InvalidArgumentException('Capacity must be positive and the student count cannot be negative.');
        }
        if ($endsOn < $startsOn) {
            throw new InvalidArgumentException('A group cannot end before it starts.');
        }
    }

    /** Never below zero, even if the group was overfilled by hand. */
    public function freeSeats(): int
    {
        return max(0, $this->capacity - $this->studentCount);
    }
}
