<?php

declare(strict_types=1);

namespace App\Domain\Scheduling;

final class Room
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly int $capacity,
    ) {
    }
}
