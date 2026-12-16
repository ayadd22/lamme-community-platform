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

class EventController extends Controller
{
    public function index(): View
    {
        $events = Cache::remember('events.index', 300, function () {
            return Event::published()
                ->with(['community', 'organizer', 'category', 'coverImage'])
                ->paginate(12);
        });

        return view('events::index', compact('events'));
    }

    public function show(Event $event): View
    {
        abort_unless($event->status === EventStatus::PUBLISHED, 404);

        $event = Cache::remember(
            "events.show.{$event->id}",
            300,
            fn() => $event->load([
                'community',
                'organizer',
                'category',
                'coverImage',
            ])
        );

        return view('events::show', compact('event'));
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
}
