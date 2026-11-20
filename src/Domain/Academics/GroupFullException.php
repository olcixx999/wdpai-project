<?php

declare(strict_types=1);

namespace App\Domain\Academics;

use DomainException;

/** The chosen group has no free seat left (or no longer exists). */
final class GroupFullException extends DomainException
{
}
