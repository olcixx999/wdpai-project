<?php

declare(strict_types=1);

namespace App\Domain\Auth;

/** What the login check needs: the account id, its password hash and whether it may log in. */
final class Credentials
{
    public function __construct(
        public readonly int $userId,
        public readonly string $passwordHash,
        public readonly bool $active,
    ) {
    }
}
