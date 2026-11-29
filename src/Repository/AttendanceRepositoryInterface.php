<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Attendance\AttendanceEntry;
use App\Domain\Attendance\AttendanceStatus;
use App\Domain\Scheduling\Lesson;

interface AttendanceRepositoryInterface
{
    /** @return list<AttendanceStatus> in the order shown on the form */
    public function statuses(): array;

    /**
     * Students enrolled in the lesson's group on the lesson day (late joiners and leavers
     * are handled by the enrolment dates), each with their saved status if there is one.
     *
     * @return list<AttendanceEntry> sorted by last name
     */
    public function entriesFor(Lesson $lesson): array;

    /**
     * Inserts or updates one status per student. Call inside a transaction.
     *
     * @param array<int, string> $statusByStudent student id => status code
     */
    public function save(int $lessonId, array $statusByStudent, ?int $markedBy): void;
}
