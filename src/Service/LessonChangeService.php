<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Scheduling\Lesson;
use App\Domain\Scheduling\LessonConflictException;
use App\Domain\Scheduling\LessonNotEditableException;
use App\Domain\Scheduling\LessonStatus;
use App\Infrastructure\Database;
use App\Repository\AuditLogInterface;
use App\Repository\LessonRepositoryInterface;
use DateTimeImmutable;
use PDOException;

/**
 * Changes to ONE lesson: cancel, restore, move to another time or room.
 * The weekly rule is never touched, so next week's lesson stays where it was.
 *
 * A free slot is checked twice: here first (to name the lesson that is in the way),
 * and by the database's exclusion constraints (for two people saving at the same moment).
 */
final class LessonChangeService
{
    /** PostgreSQL error code for "exclusion constraint violated". */
    private const EXCLUSION_VIOLATION = '23P01';

    public function __construct(
        private readonly Database $database,
        private readonly LessonRepositoryInterface $lessons,
        private readonly AuditLogInterface $audit,
    ) {
    }

    public function cancel(Lesson $lesson, ?int $actorUserId): void
    {
        if ($lesson->isCancelled()) {
            throw new LessonNotEditableException('Te zajęcia są już odwołane.');
        }
        $this->assertNotHeld($lesson);

        $this->database->transaction(function () use ($lesson, $actorUserId): void {
            $this->lessons->setStatus($lesson->id, LessonStatus::Cancelled);
            $this->audit->record($actorUserId, 'lesson_cancelled', 'lesson', $lesson->id);
        });
    }

    /** @throws LessonConflictException when the slot was taken while the lesson was cancelled */
    public function restore(Lesson $lesson, ?int $actorUserId): void
    {
        if (!$lesson->isCancelled()) {
            throw new LessonNotEditableException('Przywrócić można tylko odwołane zajęcia.');
        }

        $this->guarded(function () use ($lesson, $actorUserId): void {
            $this->assertFree($lesson, $lesson->roomId, $lesson->startsAt, $lesson->endsAt);
            $this->lessons->setStatus($lesson->id, LessonStatus::Planned);
            $this->audit->record($actorUserId, 'lesson_restored', 'lesson', $lesson->id);
        });
    }

    /** @throws LessonConflictException when the room or the teacher is busy at the new time */
    public function move(Lesson $lesson, int $roomId, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt, ?int $actorUserId): void
    {
        if ($lesson->isCancelled()) {
            throw new LessonNotEditableException('Odwołanych zajęć nie można przenieść. Najpierw je przywróć.');
        }
        $this->assertNotHeld($lesson);

        $this->guarded(function () use ($lesson, $roomId, $startsAt, $endsAt, $actorUserId): void {
            $this->assertFree($lesson, $roomId, $startsAt, $endsAt);
            $this->lessons->reschedule($lesson->id, $roomId, $startsAt, $endsAt);
            $this->audit->record($actorUserId, 'lesson_moved', 'lesson', $lesson->id, [
                'from' => $lesson->startsAt->format(DATE_ATOM),
                'to' => $startsAt->format(DATE_ATOM),
                'from_room_id' => $lesson->roomId,
                'to_room_id' => $roomId,
            ]);
        });
    }

    /** A held lesson has attendance for its date, which billing and teacher pay rely on. */
    private function assertNotHeld(Lesson $lesson): void
    {
        if ($lesson->isHeld()) {
            throw new LessonNotEditableException('Zajęcia mają już wpisaną obecność, więc nie można ich przenieść ani odwołać.');
        }
    }

    private function assertFree(Lesson $lesson, int $roomId, DateTimeImmutable $startsAt, DateTimeImmutable $endsAt): void
    {
        $conflicts = $this->lessons->findConflicts($lesson->id, $roomId, $lesson->teacherId, $startsAt, $endsAt);

        if ($conflicts !== []) {
            throw new LessonConflictException($conflicts);
        }
    }

    /**
     * Runs $work in a transaction. If someone else took the slot between our check and our
     * save, the database refuses the row (exclusion constraint); that becomes the same
     * LessonConflictException instead of a server error.
     */
    private function guarded(callable $work): void
    {
        try {
            $this->database->transaction($work);
        } catch (PDOException $exception) {
            if ($exception->getCode() === self::EXCLUSION_VIOLATION) {
                throw new LessonConflictException();
            }
            throw $exception;
        }
    }
}
