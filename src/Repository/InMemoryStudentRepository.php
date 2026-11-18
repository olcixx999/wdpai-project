<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\People\StudentSummary;
use DateTimeImmutable;

/**
 * Temporary data until the PostgreSQL repository exists (lab 8).
 * Mirrors the students in database/seed.sql, so the page will look the same after the switch.
 * Balances are sample values: the billing module does not exist yet.
 */
final class InMemoryStudentRepository implements StudentRepositoryInterface
{
    /** @var list<StudentSummary> */
    private array $students;

    public function __construct()
    {
        $this->students = [
            new StudentSummary(1, 'Kasia', 'Testowa', new DateTimeImmutable('2014-05-01'), null,
                [1 => 'Angielski A1 – dzieci'], ['Ewa Testowa'], '500 000 011', 'Rodzina Testowa', -35000),
            new StudentSummary(2, 'Tomek', 'Testowy', new DateTimeImmutable('2016-09-12'), null,
                [1 => 'Angielski A1 – dzieci'], ['Ewa Testowa'], '500 000 011', 'Rodzina Testowa', -35000),
            new StudentSummary(3, 'Zosia', 'Przykładowa', new DateTimeImmutable('2010-02-27'), null,
                [2 => 'Angielski B1 – młodzież'], ['Piotr Przykładowy', 'Maria Przykładowa'], '500 000 021', 'Rodzina Przykładowa', -35000),
            new StudentSummary(4, 'Agnieszka', 'Fikcyjna', new DateTimeImmutable('1988-06-30'), 'agnieszka.fikcyjna@example.com',
                [3 => 'Niemiecki A2 – dorośli'], [], '500 000 031', 'Rodzina Fikcyjna', 0),
            new StudentSummary(5, 'Ola', 'Fikcyjna', new DateTimeImmutable('2015-12-05'), null,
                [1 => 'Angielski A1 – dzieci'], ['Agnieszka Fikcyjna'], '500 000 031', 'Rodzina Fikcyjna', 0),
            new StudentSummary(6, 'Marek', 'Dorosły', new DateTimeImmutable('1995-04-18'), 'marek.dorosly@example.com',
                [3 => 'Niemiecki A2 – dorośli'], [], '500 000 041', 'Marek Dorosły', -32000),
            new StudentSummary(7, 'Bartek', 'Firmowy', new DateTimeImmutable('1990-08-09'), 'bartek.firmowy@example.com',
                [4 => 'Hiszpański A1 – dorośli'], [], '500 000 051', 'Firma Testowa Sp. z o.o.', 5000),
        ];

        usort(
            $this->students,
            static fn (StudentSummary $a, StudentSummary $b): int => [$a->lastName, $a->firstName] <=> [$b->lastName, $b->firstName],
        );
    }

    public function search(?string $search = null, ?int $groupId = null): array
    {
        $search = trim((string) $search);

        return array_values(array_filter(
            $this->students,
            static fn (StudentSummary $student): bool => ($groupId === null || $student->isInGroup($groupId))
                && ($search === '' || mb_stripos(
                    implode(' ', [$student->fullName(), $student->email ?? '', ...$student->guardians]),
                    $search,
                ) !== false),
        ));
    }
}
