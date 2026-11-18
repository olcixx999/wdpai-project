<?php

declare(strict_types=1);

namespace App\Domain\People;

use DomainException;

/** The student's e-mail already belongs to another person (person.email is unique). */
final class DuplicateEmailException extends DomainException
{
}
