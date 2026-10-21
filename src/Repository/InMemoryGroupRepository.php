<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Academics\Group;

/**
 * Temporary fake data until the PostgreSQL repository exists (lab 7–8).
 * Controllers depend on GroupRepositoryInterface, so swapping this out is a one-line change.
 */
final class InMemoryGroupRepository implements GroupRepositoryInterface
{
    /** @var array<int, Group> */
    private array $groups;

    public function __construct()
    {
        $this->groups = [];

        foreach (
            [
                new Group(1, 'Angielski A1 – dzieci', 'angielski', 'A1', 'Anna Testowa', 'pon., śr. 16:00–16:45', 8, 10),
                new Group(2, 'Angielski B1 – młodzież', 'angielski', 'B1', 'Jan Przykładowy', 'wt., czw. 17:00–18:30', 10, 12),
                new Group(3, 'Niemiecki A2 – dorośli', 'niemiecki', 'A2', 'Ewa Fikcyjna', 'pt. 18:00–19:30', 6, 10),
                new Group(4, 'Hiszpański A1 – dorośli', 'hiszpański', 'A1', 'Anna Testowa', 'sob. 10:00–11:30', 10, 10),
            ] as $group
        ) {
            $this->groups[$group->id] = $group;
        }
    }

    public function search(?string $search = null): array
    {
        if ($search === null || $search === '') {
            return array_values($this->groups);
        }

        $matches = array_filter(
            $this->groups,
            static fn (Group $group): bool => mb_stripos(
                $group->name . ' ' . $group->language . ' ' . $group->teacherName,
                $search,
            ) !== false,
        );

        return array_values($matches);
    }

    public function find(int $id): ?Group
    {
        return $this->groups[$id] ?? null;
    }
}
