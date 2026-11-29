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
        SELECT l.id, l.group_id, g.name AS group_name, l.room_id, r.name AS room_name,
               l.teacher_id, p.first_name || ' ' || p.last_name AS teacher_name,
               l.starts_at, l.ends_at, l.status
        FROM lesson l
        JOIN study_group g ON g.id = l.group_id
        JOIN room r ON r.id = l.room_id
        LEFT JOIN person p ON p.id = l.teacher_id
        SQL;

    public function find(int $id): ?Lesson
    {
        return $this->map($this->fetchAll(self::SELECT . ' WHERE l.id = :id', ['id' => $id]))[0] ?? null;
    }

    public function findConflicts(int $lessonId, int $roomId, ?int $teacherId, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt): array
    {
        // Same test as the exclusion constraints in 004_scheduling.sql, asked BEFORE saving,
        // so the user gets a clear message naming the lesson that is in the way.
        return $this->map($this->fetchAll(
            self::SELECT . " WHERE l.id <> :id
                AND l.status <> 'cancelled'
                AND (l.room_id = :room_id OR l.teacher_id = :teacher_id)
                AND tstzrange(l.starts_at, l.ends_at) && tstzrange(CAST(:starts_at AS timestamptz), CAST(:ends_at AS timestamptz))
              ORDER BY l.starts_at",
            [
                'id' => $lessonId,
                'room_id' => $roomId,
                'teacher_id' => $teacherId,
                'starts_at' => $startsAt->format(DATE_ATOM),
                'ends_at' => $endsAt->format(DATE_ATOM),
            ],
        ));
    }

    public function reschedule(int $lessonId, int $roomId, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt): void
    {
        $this->execute(
            'UPDATE lesson SET room_id = :room_id, starts_at = :starts_at, ends_at = :ends_at WHERE id = :id',
            ['id' => $lessonId, 'room_id' => $roomId, 'starts_at' => $startsAt->format(DATE_ATOM), 'ends_at' => $endsAt->format(DATE_ATOM)],
        );
    }

    public function setStatus(int $lessonId, LessonStatus $status): void
    {
        $this->execute('UPDATE lesson SET status = :status WHERE id = :id', ['id' => $lessonId, 'status' => $status->value]);
    }

    public function onDay(DateTimeImmutable $day, ?int $teacherId = null): array
    {
        // A local day (00:00–24:00 in Warsaw) as an exact range of moments in time;
        // the ISO 8601 format carries the time-zone offset to PostgreSQL.
        $from = $day->setTime(0, 0);

        // ":teacher_id IS NULL OR ..." keeps one query for both cases; the cast tells
        // PostgreSQL the parameter's type when it is NULL.
        return $this->map($this->fetchAll(
            self::SELECT . ' WHERE l.starts_at >= :from AND l.starts_at < :to
                AND (CAST(:teacher_id AS integer) IS NULL OR l.teacher_id = :teacher_id)
              ORDER BY l.starts_at, g.name',
            ['from' => $from->format(DATE_ATOM), 'to' => $from->modify('+1 day')->format(DATE_ATOM), 'teacher_id' => $teacherId],
        ));
    }

    public function awaitingAttendance(int $teacherId, DateTimeImmutable $now, int $limit): array
    {
        return $this->map($this->fetchAll(
            self::SELECT . " WHERE l.teacher_id = :teacher_id AND l.status = 'planned' AND l.starts_at <= :now
              ORDER BY l.starts_at LIMIT :limit",
            ['teacher_id' => $teacherId, 'now' => $now->format(DATE_ATOM), 'limit' => $limit],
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
                roomId: (int) $row['room_id'],
                roomName: $row['room_name'],
                teacherId: $row['teacher_id'] === null ? null : (int) $row['teacher_id'],
                teacherName: $row['teacher_name'],
                startsAt: (new DateTimeImmutable($row['starts_at']))->setTimezone($local),
                endsAt: (new DateTimeImmutable($row['ends_at']))->setTimezone($local),
                status: LessonStatus::from($row['status']),
            ),
            $rows,
        );
    }
}
