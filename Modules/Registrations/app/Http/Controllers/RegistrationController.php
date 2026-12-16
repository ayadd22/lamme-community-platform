<?php

namespace Modules\Registrations\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Events\Models\Event;
use Modules\Registrations\Http\Resources\RegistrationResource;
use Modules\Registrations\Models\Registration;
use Modules\Registrations\Services\RegistrationService;

class RegistrationController extends Controller
{
    public function __construct(
        private RegistrationService $registrationService,
    ) {}

    public function store(Request $request, int $eventId): JsonResponse
    {
        $registration = $this->registrationService->register(
            $eventId,
            (int) $request->user()->id,
        );

        return response()->json([
            'message' => 'Registration processed successfully.',
            'data' => new RegistrationResource($registration),
        ], 201);
    }

    public function destroy(Request $request, int $eventId): JsonResponse
    {
        $registration = $this->registrationService->cancel(
            $eventId,
            (int) $request->user()->id,
        );

        return response()->json([
            'message' => 'Registration cancelled successfully.',
            'data' => new RegistrationResource($registration),
        ]);
    }

    public function checkIn(Request $request, int $eventId): JsonResponse
    {
        $validated = $request->validate([
            'check_in_code' => ['required', 'string'],
        ]);

        $event = Event::findOrFail($eventId);

        abort_unless(
            (int) $event->organizer_id === (int) $request->user()->id,
            403
        );

        $registrationExists = Registration::query()
            ->where('event_id', $eventId)
            ->where('check_in_code', $validated['check_in_code'])
            ->exists();

        abort_unless($registrationExists, 404);

        $registration = $this->registrationService->checkIn(
            $validated['check_in_code']
        );

        return response()->json([
            'message' => 'Check-in completed successfully.',
            'data' => new RegistrationResource($registration),
        ]);
    }

    public function markAbsent(
        Request $request,
        int $eventId,
        int $userId
    ): JsonResponse {
        $event = Event::findOrFail($eventId);

        abort_unless(
            (int) $event->organizer_id === (int) $request->user()->id,
            403
        );

        $registration = $this->registrationService->markAbsent(
            $eventId,
            $userId,
        );

        return response()->json([
            'message' => 'Attendance marked as absent.',
            'data' => new RegistrationResource($registration),
        ]);
    }
}
