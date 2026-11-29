<?php

declare(strict_types=1);

namespace App\Domain\Auth;

use App\Domain\People\HasPersonName;

/** The logged-in person and their roles. Loaded from the database on every request. */
final class User
{
    use HasPersonName;

    /** @param list<Role> $roles */
    public function __construct(
        public readonly int $id,
        public readonly int $personId,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        public readonly array $roles,
    ) {
    }

    public function hasAnyRole(Role ...$roles): bool
    {
        foreach ($roles as $role) {
            if (in_array($role, $this->roles, true)) {
                return true;
            }
        }

        return false;
    }

    /** ADMIN or SECRETARY: may see and change every record of the school. */
    public function isStaff(): bool
    {
        foreach ($this->roles as $role) {
            if ($role->isStaff()) {
                return true;
            }
        }

        return false;
    }

    /** "Uczeń, Rodzic" for someone with two roles. */
    public function rolesLabel(): string
    {
        return implode(', ', array_map(static fn (Role $role): string => $role->label(), $this->roles));
    }
}
