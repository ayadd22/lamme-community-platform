<?php

namespace Modules\Audit\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Modules\Audit\Models\AuditLog;

class AuditService
{
    public function log(
        ?User $user,
        Model $auditable,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null
    ): AuditLog {
        $auditLog = new AuditLog([
            'user_id' => $user?->id,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
        ]);

        $auditLog->auditable()->associate($auditable);
        $auditLog->save();

        return $auditLog;
    }
}
