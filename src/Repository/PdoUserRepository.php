<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Auth\Credentials;
use App\Domain\Auth\Role;
use App\Domain\Auth\User;

final class PdoUserRepository extends PdoRepository implements UserRepositoryInterface
{
    public function findCredentialsByEmail(string $email): ?Credentials
    {
        $rows = $this->fetchAll(
            'SELECT u.id, u.password_hash, u.active
             FROM user_account u
             JOIN person p ON p.id = u.person_id
             WHERE lower(p.email) = lower(:email)',
            ['email' => $email],
        );

        return $rows === [] ? null : new Credentials((int) $rows[0]['id'], $rows[0]['password_hash'], (bool) $rows[0]['active']);
    }

    public function findActive(int $userId): ?User
    {
        $rows = $this->fetchAll(
            'SELECT u.id, u.person_id, p.first_name, p.last_name, p.email,
                    json_agg(r.role ORDER BY r.role) AS roles
             FROM user_account u
             JOIN person p ON p.id = u.person_id
             JOIN user_role r ON r.user_id = u.id
             WHERE u.id = :id AND u.active
             GROUP BY u.id, p.id',
            ['id' => $userId],
        );

        if ($rows === []) {
            return null;
        }

        $row = $rows[0];

        return new User(
            id: (int) $row['id'],
            personId: (int) $row['person_id'],
            firstName: $row['first_name'],
            lastName: $row['last_name'],
            email: $row['email'],
            roles: array_map(Role::from(...), json_decode($row['roles'], true, flags: JSON_THROW_ON_ERROR)),
        );
    }

    public function recordLogin(int $userId): void
    {
        $this->execute('UPDATE user_account SET last_login_at = now() WHERE id = :id', ['id' => $userId]);
    }

    public function updatePasswordHash(int $userId, string $passwordHash): void
    {
        $this->execute('UPDATE user_account SET password_hash = :hash WHERE id = :id', ['hash' => $passwordHash, 'id' => $userId]);
    }
}
