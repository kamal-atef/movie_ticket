<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;

trait RecordsAudit
{
    protected function recordAudit(?User $actor, string $action, ?string $type = null, ?int $id = null, array $details = []): void
    {
        AuditLog::create(['actor_id' => $actor?->id, 'action' => $action, 'entity_type' => $type, 'entity_id' => $id, 'details' => $details]);
    }
}
