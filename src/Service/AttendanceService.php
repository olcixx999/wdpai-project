<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Exception\ForbiddenException;
use App\Domain\Attendance\AttendanceEntry;
use App\Domain\Attendance\AttendanceNotAllowedException;
use App\Domain\Attendance\AttendanceStatus;
use App\Domain\Auth\Role;
use App\Domain\Auth\User;
use App\Domain\Scheduling\Lesson;
use App\Domain\Scheduling\LessonStatus;
use App\Infrastructure\Database;
use App\Repository\AttendanceRepositoryInterface;
use App\Repository\AuditLogInterface;
use App\Repository\LessonRepositoryInterface;
use DateTimeImmutable;

/**
 * Taking attendance for one lesson.
 *
 * Who may do it is decided here, not only in the route: staff for every lesson, a teacher
 * only for lessons they teach. The lesson id comes from the URL, so it is never trusted alone.
 */
final class AttendanceService
{
    public function __construct(
        private readonly Database $database,
        private readonly AttendanceRepositoryInterface $attendance,
        private readonly LessonRepositoryInterface $lessons,
        private readonly AuditLogInterface $audit,
    ) {
    }

    /** @throws ForbiddenException when the user may not see this lesson's attendance */
    public function assertCanTake(Lesson $lesson, User $user): void
    {
        $teachesIt = $user->hasAnyRole(Role::Teacher) && $lesson->teacherId === $user->personId;

        if (!$user->isStaff() && !$teachesIt) {
            throw new ForbiddenException('Te zajęcia prowadzi inny lektor.');
        }
    }

    /** @return list<AttendanceEntry> */
    public function entries(Lesson $lesson, User $user): array
    {
        $this->assertCanTake($lesson, $user);

        return $this->attendance->entriesFor($lesson);
    }

    /** @return list<AttendanceStatus> */
    public function statuses(): array
    {
        return $this->attendance->statuses();
    }

    /** Why attendance cannot be saved now, or null when it can. */
    public function blockedReason(Lesson $lesson, DateTimeImmutable $now): ?string
    {
        return match (true) {
            $lesson->isCancelled() => 'Zajęcia są odwołane, więc nie ma obecności do wpisania.',
            !$lesson->hasStarted($now) => 'Obecność można wpisać dopiero od początku zajęć.',
            default => null,
        };
    }

    /**
     * Saves every student's status and marks the lesson as held, all in one transaction,
     * so the lesson is never "held" with half of the attendance missing.
     *
     * @param array<int, string> $statusByStudent student id => status code (already validated)
     * @throws AttendanceNotAllowedException
     */
    public function record(Lesson $lesson, User $user, array $statusByStudent, DateTimeImmutable $now): void
    {
        $this->assertCanTake($lesson, $user);

        $reason = $this->blockedReason($lesson, $now);
        if ($reason !== null) {
            throw new AttendanceNotAllowedException($reason);
        }

        $absent = array_filter($statusByStudent, static fn (string $code): bool => str_starts_with($code, 'absent'));

        $this->database->transaction(function () use ($lesson, $user, $statusByStudent, $absent): void {
            $this->attendance->save($lesson->id, $statusByStudent, $user->id);
            $this->lessons->setStatus($lesson->id, LessonStatus::Held);
            $this->audit->record($user->id, 'attendance_saved', 'lesson', $lesson->id, [
                'students' => count($statusByStudent),
                'absent' => count($absent),
            ]);
        });
    }
}
