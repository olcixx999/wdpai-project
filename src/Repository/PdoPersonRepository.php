<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\People\NewPerson;

final class PdoPersonRepository extends PdoRepository implements PersonRepositoryInterface
{
    public function findIdByEmail(string $email): ?int
    {
        $rows = $this->fetchAll('SELECT id FROM person WHERE lower(email) = lower(:email)', ['email' => $email]);

        return $rows === [] ? null : (int) $rows[0]['id'];
    }

    public function create(NewPerson $person): int
    {
        return $this->insertReturningId(
            'INSERT INTO person (first_name, last_name, date_of_birth, email, phone)
             VALUES (:first_name, :last_name, :date_of_birth, :email, :phone)
             RETURNING id',
            [
                'first_name' => $person->firstName,
                'last_name' => $person->lastName,
                'date_of_birth' => $person->dateOfBirth?->format('Y-m-d'),
                'email' => $person->email,
                'phone' => $person->phone,
            ],
        );
    }
}
