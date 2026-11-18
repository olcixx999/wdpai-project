<?php

declare(strict_types=1);

namespace App\Repository;

final class PdoBillingProfileRepository extends PdoRepository implements BillingProfileRepositoryInterface
{
    public function findIdByPayer(int $payerPersonId): ?int
    {
        $rows = $this->fetchAll(
            'SELECT id FROM billing_profile WHERE payer_person_id = :payer ORDER BY id LIMIT 1',
            ['payer' => $payerPersonId],
        );

        return $rows === [] ? null : (int) $rows[0]['id'];
    }

    public function create(string $name, int $payerPersonId, ?string $email): int
    {
        return $this->insertReturningId(
            'INSERT INTO billing_profile (name, payer_person_id, email) VALUES (:name, :payer, :email) RETURNING id',
            ['name' => $name, 'payer' => $payerPersonId, 'email' => $email],
        );
    }
}
