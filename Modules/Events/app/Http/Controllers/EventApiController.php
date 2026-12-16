<?php

namespace Modules\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Enums\EventVisibility;
use Modules\Events\Http\Resources\EventResource;
use Modules\Events\Models\Event;

class EventApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'in:in_person,online'],
            'community_id' => ['sometimes', 'integer', 'exists:communities,id'],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date', 'after_or_equal:date_from'],
        ]);

        $query = Event::query()
            ->published()
            ->with(['community', 'organizer', 'category'])
            ->where(function ($query) use ($request) {
                $query->where('visibility', EventVisibility::PUBLIC->value);

                if ($request->user()) {
                    $query->orWhere(function ($query) use ($request) {
                        $query->where(
                            'visibility',
                            EventVisibility::COMMUNITY_ONLY->value
                        )->whereHas('community', function ($query) use ($request) {
                            $query->whereHas('memberships', function ($query) use ($request) {
                                $query->where('user_id', $request->user()->id);
                            });
                        });
                    });
                }
            });

        if (isset($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        if (isset($validated['community_id'])) {
            $query->where('community_id', $validated['community_id']);
        }

        if (isset($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        if (isset($validated['date_from'])) {
            $query->whereDate('starts_at', '>=', $validated['date_from']);
        }

        if (isset($validated['date_to'])) {
            $query->whereDate('starts_at', '<=', $validated['date_to']);
        }

        $events = $query
            ->orderBy('starts_at')
            ->paginate(12)
            ->withQueryString();

        return response()->json([
            'message' => 'Events retrieved successfully.',
            'data' => EventResource::collection($events),
            'meta' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total(),
            ],
            'links' => [
                'first' => $events->url(1),
                'last' => $events->url($events->lastPage()),
                'prev' => $events->previousPageUrl(),
                'next' => $events->nextPageUrl(),
            ],
        ]);
    }

    public function show(Request $request, Event $event): JsonResponse
    {
        abort_unless(
            $event->status === EventStatus::PUBLISHED,
            404
        );

        $event->load(['community', 'organizer', 'category']);

        if ($event->visibility === EventVisibility::COMMUNITY_ONLY) {
            abort_unless(
                $request->user()
                    && $event->community()
                    ->whereHas('memberships', function ($query) use ($request) {
                        $query->where('user_id', $request->user()->id);
                    })
                    ->exists(),
                403
            );
        }

        return response()->json([
            'message' => 'Event retrieved successfully.',
            'data' => new EventResource($event),
        ]);
    }
}
