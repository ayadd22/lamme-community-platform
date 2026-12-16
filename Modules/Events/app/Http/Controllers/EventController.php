<?php

namespace Modules\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\Communities\Models\Community;
use Modules\Events\Enums\EventStatus;
use Modules\Events\Http\Requests\StoreEventRequest;
use Modules\Events\Http\Requests\UpdateEventRequest;
use Modules\Events\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Modules\Events\Enums\EventType;
use Modules\Events\Models\Category;
use Modules\Registrations\Models\Registration;
use Illuminate\Support\Facades\Auth;


class EventController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', 'in:in_person,online'],
            'community_id' => ['nullable', 'integer', 'exists:communities,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = Event::upcoming()
            ->with(['community', 'organizer', 'category', 'coverImage']);

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['community_id'])) {
            $query->where('community_id', $filters['community_id']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('starts_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('starts_at', '<=', $filters['date_to']);
        }

        $events = $query->paginate(12)->withQueryString();

        $communities = Community::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('events::index', compact(
            'events',
            'filters',
            'communities',
            'categories',
        ));
    }

    public function show(Event $event): View
    {
        abort_unless($event->status === EventStatus::PUBLISHED, 404);

        $event->load([
            'community',
            'organizer',
            'category',
            'coverImage',
        ]);
        $registration = Auth::check()
            ? Registration::query()
            ->where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->first()
            : null;

        return view('events::show', compact(
            'event',
            'registration',
        ));
    }


    public function store(StoreEventRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $community = Community::findOrFail($data['community_id']);

        abort_unless(
            $community->memberships()
                ->where('user_id', $request->user()->id)
                ->where('role', 'organizer')
                ->exists(),
            403
        );

        $data['organizer_id'] = $request->user()->id;
        $data['slug'] = $data['slug'] ?? Str::slug($data['title']) . '-' . Str::random(6);
        unset($data['cover_image']);

        $event = Event::create($data);

        $this->storeCoverImage($request, $event);

        return redirect()
            ->route('events.show', $event)
            ->with('success', 'Event created successfully.');
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        abort_unless($event->organizer_id === $request->user()->id, 403);

        $data = $request->validated();
        unset($data['cover_image']);

        if (isset($data['title']) && ! isset($data['slug'])) {
            $data['slug'] = Str::slug($data['title']) . '-' . Str::random(6);
        }

        $event->update($data);

        $this->storeCoverImage($request, $event);

        return back()->with('success', 'Event updated successfully.');
    }

    public function publish(Event $event): RedirectResponse
    {
        abort_unless($event->organizer_id === request()->user()?->id, 403);
        abort_if($event->status !== EventStatus::DRAFT, 422);

        $event->update(['status' => EventStatus::PUBLISHED]);

        return back()->with('success', 'Event published successfully.');
    }

    public function cancel(Event $event): RedirectResponse
    {
        abort_unless($event->organizer_id === request()->user()?->id, 403);
        abort_if($event->status !== EventStatus::PUBLISHED, 422);

        $event->update(['status' => EventStatus::CANCELLED]);

        event(new \Modules\Events\Events\EventCancelled(
            eventId: $event->id,
            communityId: $event->community_id,
        ));

        return back()->with('success', 'Event cancelled successfully.');
    }


    public function cover(Event $event)
    {
        abort_unless($event->status === EventStatus::PUBLISHED, 404);

        $attachment = $event->coverImage;

        abort_unless($attachment, 404);

        abort_unless(
            Storage::disk($attachment->disk)->exists($attachment->path),
            404
        );

        return Response::make(
            Storage::disk($attachment->disk)->get($attachment->path),
            200,
            [
                'Content-Type' => $attachment->mime_type,
                'Content-Disposition' => 'inline',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }


    private function storeCoverImage(Request $request, Event $event): void
    {
        if (! $request->hasFile('cover_image')) {
            return;
        }

        $file = $request->file('cover_image');

        $path = $file->store('events/covers', 'private');

        if (! $path) {
            throw new \RuntimeException('Failed to store event cover image.');
        }

        $oldAttachment = $event->coverImage;

        $event->coverImage()->create([
            'uploaded_by' => $request->user()->id,
            'collection' => 'cover',
            'disk' => 'private',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        if ($oldAttachment) {
            Storage::disk($oldAttachment->disk)->delete($oldAttachment->path);
            $oldAttachment->delete();
        }

        Cache::forget("events.show.{$event->id}");
        Cache::forget('events.index');
        Cache::forget('events.upcoming');
    }

    public function create(): View
    {
        $communities = Community::query()
            ->whereHas('memberships', function ($query) {
                $query->where('user_id', request()->user()->id)
                    ->where('role', 'organizer');
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('events::organizer.create', compact(
            'communities',
            'categories',
        ));
    }

    public function edit(Event $event): View
    {
        abort_unless(
            (int) $event->organizer_id === (int) request()->user()->id,
            403
        );

        $categories = Category::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('events::organizer.edit', compact(
            'event',
            'categories',
        ));
    }
}
