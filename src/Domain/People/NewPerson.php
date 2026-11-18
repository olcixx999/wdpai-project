<?php

declare(strict_types=1);

namespace App\Domain\People;

use DateTimeImmutable;

/** Data for a person who does not exist in the database yet (a new student or guardian). */
final class NewPerson
{
    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly ?DateTimeImmutable $dateOfBirth = null,
        public readonly ?string $email = null,
        public readonly ?string $phone = null,
    ) {
    }

    public function fullName(): string
    {
        return $this->firstName . ' ' . $this->lastName;
    }
}
