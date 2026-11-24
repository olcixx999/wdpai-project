<?php

declare(strict_types=1);

namespace App\Domain\Auth;

/** What a user may do. Values match the CHECK constraint on user_role.role. */
enum Role: string
{
    case Admin = 'ADMIN';
    case Secretary = 'SECRETARY';
    case Teacher = 'TEACHER';
    case Parent = 'PARENT';
    case Student = 'STUDENT';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Secretary => 'Sekretariat',
            self::Teacher => 'Lektor',
            self::Parent => 'Rodzic',
            self::Student => 'Uczeń',
        };
    }

    /** Staff run the school; parents and students only see their own records. */
    public function isStaff(): bool
    {
        return in_array($this, [self::Admin, self::Secretary], true);
    }
}
