<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Scheduling\Lesson;
use App\Domain\Scheduling\ScheduleRule;
use DateTimeImmutable;

interface LessonRepositoryInterface
{
    /** @return list<Lesson> every lesson (also cancelled) that starts on this local day, by start time */
    public function onDay(DateTimeImmutable $day): array;

    /** @return list<Lesson> the next lessons of a group from $from on */
    public function upcomingForGroup(int $groupId, DateTimeImmutable $from, int $limit): array;

    /** @return list<ScheduleRule> the group's weekly plan, Monday first */
    public function rulesForGroup(int $groupId): array;
}
