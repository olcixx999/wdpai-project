<?php

declare(strict_types=1);

namespace App\Domain\People;

/** A guardian found by the live search, with the first names of their current children. */
final class GuardianMatch
{
    use HasPersonName;

    /** @param list<string> $children */
    public function __construct(
        public readonly int $id,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly ?string $email,
        public readonly ?string $phone,
        public readonly array $children,
    ) {
    }

    /** @return array{id: int, name: string, email: string|null, phone: string|null, children: list<string>} */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->fullName(),
            'email' => $this->email,
            'phone' => $this->phone,
            'children' => $this->children,
        ];
    }
}
