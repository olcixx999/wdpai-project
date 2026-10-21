<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Academics\Group;

interface GroupRepositoryInterface
{
    /** @return list<Group> groups whose name, language or teacher contains $search */
    public function search(?string $search = null): array;

    public function find(int $id): ?Group;
}
