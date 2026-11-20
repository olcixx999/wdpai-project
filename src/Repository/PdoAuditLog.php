<?php

declare(strict_types=1);

namespace App\Repository;

final class PdoAuditLog extends PdoRepository implements AuditLogInterface
{
    public function record(
        ?int $userId,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        array $details = [],
        ?string $ipAddress = null,
    ): void {
        $this->execute(
            'INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address)
             VALUES (:user_id, :action, :entity_type, :entity_id, CAST(:details AS jsonb), CAST(:ip AS inet))',
            [
                'user_id' => $userId,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'details' => json_encode($details, JSON_THROW_ON_ERROR),
                // Only a valid IP address is stored; anything else becomes NULL.
                'ip' => filter_var($ipAddress, FILTER_VALIDATE_IP) ?: null,
            ],
        );
    }
}
