<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Scheduling\Lesson;
use App\Domain\Scheduling\LessonStatus;
use App\Domain\Scheduling\ScheduleRule;
use DateTimeImmutable;

interface LessonRepositoryInterface
{
    public function find(int $id): ?Lesson;

    /**
     * Lessons that would collide with $lessonId at the new time: same room or same teacher,
     * overlapping time, not cancelled. The lesson itself is ignored.
     *
     * @return list<Lesson>
     */
    public function findConflicts(int $lessonId, int $roomId, ?int $teacherId, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt): array;

    public function reschedule(int $lessonId, int $roomId, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt): void;

    public function setStatus(int $lessonId, LessonStatus $status): void;

    /**
     * @param int|null $teacherId only this teacher's lessons (person id), or all when null
     * @return list<Lesson> every lesson (also cancelled) that starts on this local day, by start time
     */
    public function onDay(DateTimeImmutable $day, ?int $teacherId = null): array;

    /** @return list<Lesson> a teacher's lessons that have started but have no attendance yet, oldest first */
    public function awaitingAttendance(int $teacherId, DateTimeImmutable $now, int $limit): array;

    /** @return list<Lesson> the next lessons of a group from $from on */
    public function upcomingForGroup(int $groupId, DateTimeImmutable $from, int $limit): array;

    /** @return list<ScheduleRule> the group's weekly plan, Monday first */
    public function rulesForGroup(int $groupId): array;
}
