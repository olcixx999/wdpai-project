<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

/** Values match the CHECK constraint on lesson.status. */
enum LessonStatus: string
{
    case Planned = 'planned';
    case Held = 'held';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Zaplanowane',
            self::Held => 'Odbyte',
            self::Cancelled => 'Odwołane',
        };
    }

    /** Colour of the status badge: the "badge--{tone}" CSS class. */
    public function tone(): string
    {
        return match ($this) {
            self::Planned => 'primary',
            self::Held => 'success',
            self::Cancelled => 'danger',
        };
    }
}
