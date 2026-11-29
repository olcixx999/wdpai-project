<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Attendance\AttendanceEntry;
use App\Domain\Attendance\AttendanceStatus;
use App\Domain\Scheduling\Lesson;

final class PdoAttendanceRepository extends PdoRepository implements AttendanceRepositoryInterface
{
    public function statuses(): array
    {
        return array_map(
            static fn (array $row): AttendanceStatus => new AttendanceStatus($row['code'], $row['label'], (bool) $row['billable']),
            $this->fetchAll('SELECT code, label, billable FROM attendance_status ORDER BY sort_order'),
        );
    }

    public function entriesFor(Lesson $lesson): array
    {
        // The lesson day in Polish local time decides who was enrolled, the same rule
        // the seed uses. LEFT JOIN: students without a saved status are listed too.
        $rows = $this->fetchAll(
            "SELECT p.id, p.first_name, p.last_name, a.status_code
             FROM lesson l
             JOIN enrollment e ON e.group_id = l.group_id
                 AND e.enrolled_on <= (l.starts_at AT TIME ZONE 'Europe/Warsaw')::date
                 AND (e.left_on IS NULL OR e.left_on >= (l.starts_at AT TIME ZONE 'Europe/Warsaw')::date)
             JOIN person p ON p.id = e.student_id
             LEFT JOIN attendance a ON a.lesson_id = l.id AND a.student_id = e.student_id
             WHERE l.id = :lesson_id
             ORDER BY p.last_name, p.first_name",
            ['lesson_id' => $lesson->id],
        );

        return array_map(
            static fn (array $row): AttendanceEntry => new AttendanceEntry(
                (int) $row['id'],
                $row['first_name'],
                $row['last_name'],
                $row['status_code'],
            ),
            $rows,
        );
    }

    public function save(int $lessonId, array $statusByStudent, ?int $markedBy): void
    {
        // Upsert: the first save inserts, a correction later updates the same row
        // (primary key lesson_id + student_id), so there is never a duplicate.
        $statement = $this->pdo()->prepare(
            'INSERT INTO attendance (lesson_id, student_id, status_code, marked_by)
             VALUES (:lesson_id, :student_id, :status_code, :marked_by)
             ON CONFLICT (lesson_id, student_id) DO UPDATE
                 SET status_code = EXCLUDED.status_code, marked_by = EXCLUDED.marked_by, marked_at = now()
                 WHERE attendance.status_code <> EXCLUDED.status_code',
        );

        foreach ($statusByStudent as $studentId => $statusCode) {
            $statement->execute([
                'lesson_id' => $lessonId,
                'student_id' => $studentId,
                'status_code' => $statusCode,
                'marked_by' => $markedBy,
            ]);
        }
    }
}
