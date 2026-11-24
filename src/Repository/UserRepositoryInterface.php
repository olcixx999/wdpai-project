<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Auth\Credentials;
use App\Domain\Auth\User;

interface UserRepositoryInterface
{
    /** Looks up the account by the person's e-mail, case-insensitively. */
    public function findCredentialsByEmail(string $email): ?Credentials;

    /** An ACTIVE account with its roles, or null. */
    public function findActive(int $userId): ?User;

    public function recordLogin(int $userId): void;

    public function updatePasswordHash(int $userId, string $passwordHash): void;
}
