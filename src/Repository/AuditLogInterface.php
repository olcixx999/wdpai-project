<?php

declare(strict_types=1);

namespace App\Repository;

interface AuditLogInterface
{
    /** @param array<string, scalar|null> $details */
    public function record(
        ?int $userId,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        array $details = [],
        ?string $ipAddress = null,
    ): void;
}
