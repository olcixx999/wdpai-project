<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

use DomainException;

/** The change does not fit the lesson's state, e.g. moving a cancelled lesson. */
final class LessonNotEditableException extends DomainException
{
}
