<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use DomainException;

/** The new time is taken: the room or the teacher already has a lesson then. */
final class LessonConflictException extends DomainException
{
    /** @param list<Lesson> $conflicts the lessons in the way (empty when only the database noticed) */
    public function __construct(public readonly array $conflicts = [])
    {
        parent::__construct('Lesson time conflicts with another lesson.');
    }
}
