<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use DateTimeImmutable;

/** One real lesson (a row of `lesson`) with the names needed to show it. */
final class Lesson
{
    public function __construct(
        public readonly int $id,
        public readonly int $groupId,
        public readonly string $groupName,
        public readonly int $roomId,
        public readonly string $roomName,
        public readonly ?int $teacherId,
        public readonly ?string $teacherName,
        public readonly DateTimeImmutable $startsAt,
        public readonly DateTimeImmutable $endsAt,
        public readonly LessonStatus $status,
    ) {
    }

    public function isCancelled(): bool
    {
        return $this->status === LessonStatus::Cancelled;
    }
}
