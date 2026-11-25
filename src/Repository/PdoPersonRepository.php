<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\People\GuardianMatch;
use App\Domain\People\NewPerson;

final class PdoPersonRepository extends PdoRepository implements PersonRepositoryInterface
{
    public function findIdByEmail(string $email): ?int
    {
        $rows = $this->fetchAll('SELECT id FROM person WHERE lower(email) = lower(:email)', ['email' => $email]);

        return $rows === [] ? null : (int) $rows[0]['id'];
    }

    public function exists(int $id): bool
    {
        return $this->fetchAll('SELECT 1 FROM person WHERE id = :id', ['id' => $id]) !== [];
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

    public function searchGuardians(string $text, int $limit): array
    {
        $digits = preg_replace('/\D/', '', $text);

        $rows = $this->fetchAll(
            "SELECT p.id, p.first_name, p.last_name, p.email, p.phone,
                    json_agg(c.first_name ORDER BY c.first_name) AS children
             FROM person p
             JOIN guardianship gs ON gs.guardian_id = p.id
             JOIN person c ON c.id = gs.student_id
             WHERE (gs.valid_to IS NULL OR gs.valid_to >= CURRENT_DATE)
               AND (p.email ILIKE :pattern
                    OR p.first_name || ' ' || p.last_name ILIKE :pattern
                    -- phone typed with or without spaces: compare digits only
                    OR regexp_replace(p.phone, '[^0-9]', '', 'g') LIKE :digits)
             GROUP BY p.id
             ORDER BY p.last_name, p.first_name
             LIMIT :limit",
            [
                'pattern' => self::containsPattern($text),
                // Fewer than 3 digits would match almost every phone, so the phone is not searched.
                'digits' => strlen((string) $digits) >= 3 ? '%' . $digits . '%' : null,
                'limit' => $limit,
            ],
        );

        return array_map(
            static fn (array $row): GuardianMatch => new GuardianMatch(
                (int) $row['id'],
                $row['first_name'],
                $row['last_name'],
                $row['email'],
                $row['phone'],
                json_decode($row['children'], true, flags: JSON_THROW_ON_ERROR),
            ),
            $rows,
        );
    }
}
