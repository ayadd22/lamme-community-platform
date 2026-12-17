<?php

namespace Modules\Registrations\Observers;

use Modules\Audit\Services\AuditService;
use Modules\Registrations\Models\Registration;
use Illuminate\Support\Facades\Auth;

class RegistrationObserver
{
    public function __construct(
        private AuditService $auditService
    ) {}

    public function updated(Registration $registration): void
    {
        if (! $registration->wasChanged('status')) {
            return;
        }

        $oldStatus = $registration->getOriginal('status');
        $newStatus = $registration->status->value;

        $this->auditService->log(
            user: Auth::user(),
            auditable: $registration,
            action: 'registration.status_changed',
            oldValues: [
                'status' => $oldStatus,
            ],
            newValues: [
                'status' => $newStatus,
            ],
        );
    }
}
