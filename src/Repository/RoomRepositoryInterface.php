<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Scheduling\Room;

interface RoomRepositoryInterface
{
    /** @return list<Room> sorted by name */
    public function all(): array;
}
