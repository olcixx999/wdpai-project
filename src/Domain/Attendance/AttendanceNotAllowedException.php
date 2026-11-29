<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

use DomainException;

/** Attendance cannot be taken for this lesson now, e.g. it is cancelled or has not started. */
final class AttendanceNotAllowedException extends DomainException
{
}
