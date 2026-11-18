<?php

declare(strict_types=1);

namespace App\Domain\People;

use DateTimeImmutable;

/**
 * One row of the students list: the student plus what the secretary needs to see
 * next to them (groups, guardians, payer, balance). A read model, not the full Student.
 */
final class StudentSummary
{
    /**
     * @param array<int, string> $groups group id => group name (active enrollments only)
     * @param list<string> $guardians guardian names; empty for adult students
     * @param int $balanceCents below zero = owes money, above zero = credit (overpayment)
     */
    public function __construct(
        public readonly int $id,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly ?DateTimeImmutable $dateOfBirth,
        public readonly ?string $email,
        public readonly array $groups,
        public readonly array $guardians,
        public readonly ?string $contactPhone,
        public readonly string $payer,
        public readonly int $balanceCents,
    ) {
    }

    public function fullName(): string
    {
        return $this->firstName . ' ' . $this->lastName;
    }

    /** "Kasia Testowa" → "KT", shown in the avatar circle. */
    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->firstName, 0, 1) . mb_substr($this->lastName, 0, 1));
    }

    /** Age is always derived from the date of birth, never stored (it changes every year). */
    public function age(DateTimeImmutable $today): ?int
    {
        return $this->dateOfBirth === null ? null : Adulthood::ageOn($this->dateOfBirth, $today);
    }

    public function isInGroup(int $groupId): bool
    {
        return isset($this->groups[$groupId]);
    }
}
