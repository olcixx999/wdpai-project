<?php

declare(strict_types=1);

namespace App\Domain\People;

use DomainException;

/** The guardian chosen in the search does not exist (any more, or the id was made up). */
final class UnknownGuardianException extends DomainException
{
}
