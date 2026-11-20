<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Academics\Group;
use DateTimeImmutable;

final class PdoGroupRepository extends PdoRepository implements GroupRepositoryInterface
{
    /**
     * One query for the list and for a single group. LEFT JOINs because a group may have
     * no teacher (SET NULL) and no students yet; only ACTIVE enrollments are counted.
     */
    private const SELECT = <<<'SQL'
        SELECT g.id, g.name, c.language, l.code AS level,
               p.first_name || ' ' || p.last_name AS teacher_name,
               g.starts_on, g.ends_on, g.capacity,
               COUNT(e.id) AS student_count
        FROM study_group g
        JOIN course c ON c.id = g.course_id
        JOIN level l ON l.id = g.level_id
        LEFT JOIN person p ON p.id = g.teacher_id
        LEFT JOIN enrollment e ON e.group_id = g.id AND e.left_on IS NULL
        WHERE %s
        GROUP BY g.id, c.language, l.code, l.sort_order, p.first_name, p.last_name
        ORDER BY c.language, l.sort_order, g.name
        SQL;

    public function search(?string $search = null): array
    {
        $search = trim((string) $search);

        if ($search === '') {
            return $this->map($this->fetchAll(sprintf(self::SELECT, 'TRUE')));
        }

        $rows = $this->fetchAll(
            sprintf(self::SELECT, "(g.name ILIKE :pattern OR c.language ILIKE :pattern
                OR p.first_name || ' ' || p.last_name ILIKE :pattern)"),
            ['pattern' => self::containsPattern($search)],
        );

        return $this->map($rows);
    }

    public function find(int $id): ?Group
    {
        $rows = $this->fetchAll(sprintf(self::SELECT, 'g.id = :id'), ['id' => $id]);

        return $rows === [] ? null : $this->toGroup($rows[0]);
    }

    /**
     * FOR UPDATE locks this one study_group row. A second registration for the same group
     * waits here until the first transaction commits, so two people can never both take
     * the last seat.
     *
     * Two separate statements on purpose: PostgreSQL gives every statement a snapshot of
     * the data taken when the statement STARTS. Counting in the same statement as the lock
     * would use the snapshot from before the wait and miss the student who just took the
     * seat. A new statement after the lock sees everything committed until then.
     */
    public function lockFreeSeats(int $groupId): ?int
    {
        $locked = $this->fetchAll('SELECT capacity FROM study_group WHERE id = :id FOR UPDATE', ['id' => $groupId]);

        if ($locked === []) {
            return null;
        }

        $taken = $this->fetchAll(
            'SELECT COUNT(*) AS taken FROM enrollment WHERE group_id = :id AND left_on IS NULL',
            ['id' => $groupId],
        );

        return (int) $locked[0]['capacity'] - (int) $taken[0]['taken'];
    }

    public function enroll(int $groupId, int $studentId, DateTimeImmutable $enrolledOn): void
    {
        $this->execute(
            'INSERT INTO enrollment (group_id, student_id, enrolled_on) VALUES (:group_id, :student, :enrolled_on)',
            ['group_id' => $groupId, 'student' => $studentId, 'enrolled_on' => $enrolledOn->format('Y-m-d')],
        );
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<Group>
     */
    private function map(array $rows): array
    {
        return array_map($this->toGroup(...), $rows);
    }

    /** @param array<string, mixed> $row */
    private function toGroup(array $row): Group
    {
        return new Group(
            id: (int) $row['id'],
            name: $row['name'],
            language: $row['language'],
            level: $row['level'],
            teacherName: $row['teacher_name'],
            startsOn: new DateTimeImmutable($row['starts_on']),
            endsOn: new DateTimeImmutable($row['ends_on']),
            studentCount: (int) $row['student_count'],
            capacity: (int) $row['capacity'],
        );
    }
}
