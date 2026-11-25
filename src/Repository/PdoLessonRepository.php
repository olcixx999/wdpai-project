<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Scheduling\Lesson;
use App\Domain\Scheduling\LessonStatus;
use App\Domain\Scheduling\ScheduleRule;
use DateTimeImmutable;
use DateTimeZone;

final class PdoLessonRepository extends PdoRepository implements LessonRepositoryInterface
{
    private const SELECT = <<<'SQL'
        SELECT l.id, l.group_id, g.name AS group_name, r.name AS room_name,
               p.first_name || ' ' || p.last_name AS teacher_name,
               l.starts_at, l.ends_at, l.status
        FROM lesson l
        JOIN study_group g ON g.id = l.group_id
        JOIN room r ON r.id = l.room_id
        LEFT JOIN person p ON p.id = l.teacher_id
        SQL;

    public function onDay(DateTimeImmutable $day): array
    {
        // A local day (00:00–24:00 in Warsaw) as an exact range of moments in time;
        // the ISO 8601 format carries the time-zone offset to PostgreSQL.
        $from = $day->setTime(0, 0);

        return $this->map($this->fetchAll(
            self::SELECT . ' WHERE l.starts_at >= :from AND l.starts_at < :to ORDER BY l.starts_at, g.name',
            ['from' => $from->format(DATE_ATOM), 'to' => $from->modify('+1 day')->format(DATE_ATOM)],
        ));
    }

    public function upcomingForGroup(int $groupId, DateTimeImmutable $from, int $limit): array
    {
        return $this->map($this->fetchAll(
            self::SELECT . ' WHERE l.group_id = :group_id AND l.starts_at >= :from ORDER BY l.starts_at LIMIT :limit',
            ['group_id' => $groupId, 'from' => $from->format(DATE_ATOM), 'limit' => $limit],
        ));
    }

    public function rulesForGroup(int $groupId): array
    {
        $rows = $this->fetchAll(
            "SELECT sr.id, sr.weekday, to_char(sr.starts_at, 'HH24:MI') AS starts_at,
                    to_char(sr.ends_at, 'HH24:MI') AS ends_at, r.name AS room_name
             FROM schedule_rule sr
             JOIN room r ON r.id = sr.room_id
             WHERE sr.group_id = :group_id
             ORDER BY sr.weekday, sr.starts_at",
            ['group_id' => $groupId],
        );

        return array_map(
            static fn (array $row): ScheduleRule => new ScheduleRule(
                (int) $row['id'],
                (int) $row['weekday'],
                $row['starts_at'],
                $row['ends_at'],
                $row['room_name'],
            ),
            $rows,
        );
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<Lesson>
     */
    private function map(array $rows): array
    {
        // PostgreSQL returns moments with an offset; they are shown in the app's local time zone.
        $local = new DateTimeZone(date_default_timezone_get());

        return array_map(
            static fn (array $row): Lesson => new Lesson(
                id: (int) $row['id'],
                groupId: (int) $row['group_id'],
                groupName: $row['group_name'],
                roomName: $row['room_name'],
                teacherName: $row['teacher_name'],
                startsAt: (new DateTimeImmutable($row['starts_at']))->setTimezone($local),
                endsAt: (new DateTimeImmutable($row['ends_at']))->setTimezone($local),
                status: LessonStatus::from($row['status']),
            ),
            $rows,
        );
    }
}
