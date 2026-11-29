<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use DomainException;

/** A month cannot be billed while some of its lessons have no attendance. */
final class AttendanceMissingException extends DomainException
{
    public function __construct(public readonly int $unmarkedLessons)
    {
        parent::__construct("{$unmarkedLessons} lesson(s) without attendance.");
    }
}
