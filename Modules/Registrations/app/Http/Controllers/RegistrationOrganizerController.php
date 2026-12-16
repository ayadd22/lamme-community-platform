<?php

namespace Modules\Registrations\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Events\Models\Event;
use Modules\Registrations\Models\Registration;
use Modules\Registrations\Services\RegistrationService;

class RegistrationOrganizerController extends Controller
{
    public function index(Event $event, Request $request): View
    {
        abort_unless(
            (int) $event->organizer_id === (int) $request->user()->id,
            403
        );

        $registrations = Registration::query()
            ->where('event_id', $event->id)
            ->with('user')
            ->orderBy('created_at')
            ->paginate(20);

        return view('registrations::organizer.index', compact(
            'event',
            'registrations',
        ));
    }

    public function checkIn(
        Event $event,
        Request $request,
        RegistrationService $registrationService,
    ): RedirectResponse {
        abort_unless(
            (int) $event->organizer_id === (int) $request->user()->id,
            403
        );

        $validated = $request->validate([
            'check_in_code' => ['required', 'string'],
        ]);

        $registrationService->checkIn($validated['check_in_code']);

        return back()->with('success', 'Check-in completed successfully.');
    }

    public function markAbsent(
        Event $event,
        int $userId,
        Request $request,
        RegistrationService $registrationService,
    ): RedirectResponse {
        abort_unless(
            (int) $event->organizer_id === (int) $request->user()->id,
            403
        );

        $registrationService->markAbsent($event->id, $userId);

        return back()->with('success', 'Attendance marked as absent.');
    }
}
