<?php

declare(strict_types=1);

namespace App\Domain\People;

/**
 * Name helpers for every class that has $firstName and $lastName
 * (a user, a student on a list, a new person), written once.
 */
trait HasPersonName
{
    public function fullName(): string
    {
        return $this->firstName . ' ' . $this->lastName;
    }

    /** "Kasia Testowa" → "KT", shown in avatar circles. */
    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->firstName, 0, 1) . mb_substr($this->lastName, 0, 1));
    }
}
