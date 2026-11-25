<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Scheduling\Room;

final class PdoRoomRepository extends PdoRepository implements RoomRepositoryInterface
{
    public function all(): array
    {
        return array_map(
            static fn (array $row): Room => new Room((int) $row['id'], $row['name'], (int) $row['capacity']),
            $this->fetchAll('SELECT id, name, capacity FROM room ORDER BY name'),
        );
    }
}
