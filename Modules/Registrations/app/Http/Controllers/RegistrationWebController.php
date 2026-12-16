<?php

namespace Modules\Registrations\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Registrations\Services\RegistrationService;

class RegistrationWebController extends Controller
{
    public function __construct(
        private RegistrationService $registrationService,
    ) {}

    public function store(Request $request, int $eventId): RedirectResponse
    {
        $registration = $this->registrationService->register(
            $eventId,
            (int) $request->user()->id,
        );

        $message = $registration->status->value === 'waitlisted'
            ? 'You have been added to the waitlist.'
            : 'Registration completed successfully.';

        return redirect()
            ->route('events.show', $eventId)
            ->with('success', $message);
    }

    public function destroy(Request $request, int $eventId): RedirectResponse
    {
        $this->registrationService->cancel(
            $eventId,
            (int) $request->user()->id,
        );

        return redirect()
            ->route('events.show', $eventId)
            ->with('success', 'Registration cancelled successfully.');
    }
}
