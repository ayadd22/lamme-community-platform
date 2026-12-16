@extends('communities::layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <a href="{{ route('events.index') }}" class="text-blue-600">
        Back to events
    </a>

    <h1 class="mt-4 text-3xl font-bold">{{ $event->title }}</h1>

    @if ($event->coverImage)
    <img
        src="{{ route('events.cover', $event) }}"
        alt="{{ $event->title }}"
        class="mt-6 max-h-96 rounded-lg object-cover">
    @endif

    <p class="mt-4">{{ $event->description }}</p>

    <div class="mt-6 space-y-2">
        <p><strong>Community:</strong> {{ $event->community->name }}</p>
        <p><strong>Organizer:</strong> {{ $event->organizer->name }}</p>
        <p><strong>Category:</strong> {{ $event->category?->name ?? 'Uncategorized' }}</p>
        <p><strong>Type:</strong> {{ $event->type->value }}</p>
        <p><strong>Starts:</strong> {{ $event->starts_at->format('Y-m-d H:i') }}</p>
        <p><strong>Ends:</strong> {{ $event->ends_at->format('Y-m-d H:i') }}</p>
        <p><strong>Location:</strong> {{ $event->location ?? 'Online' }}</p>
        <p><strong>Capacity:</strong> {{ $event->capacity }}</p>
    </div>

    @auth
    @if (auth()->id() !== $event->organizer_id)
    <div class="mt-6">
        @if ($registration && in_array($registration->status->value, ['confirmed', 'waitlisted']))
        <p class="mb-3">
            <strong>Your registration status:</strong>
            {{ ucfirst($registration->status->value) }}
        </p>

        @if ($registration->status->value === 'waitlisted')
        <p class="mb-3">
            Waitlist position: {{ $registration->waitlist_position }}
        </p>
        @endif

        <form method="POST" action="{{ route('events.unregister', $event->id) }}">
            @csrf
            @method('DELETE')
            <button class="rounded bg-red-600 px-4 py-2 text-white">
                Cancel Registration
            </button>
        </form>
        @elseif (! $registration || $registration->status->value === 'cancelled')
        <form method="POST" action="{{ route('events.register', $event->id) }}">
            @csrf
            <button class="rounded bg-blue-600 px-4 py-2 text-white">
                Register
            </button>
        </form>
        @else
        <p>
            <strong>Your registration status:</strong>
            {{ ucfirst($registration->status->value) }}
        </p>
        @endif
    </div>
    @endif
    @else
    <p class="mt-6 text-gray-600">
        Please log in to register for this event.
    </p>
    @endauth

    @auth
    @if (auth()->id() === $event->organizer_id)
    <div class="mt-6 flex gap-3">
        @if ($event->status->value === 'draft')
        <form method="POST" action="{{ route('events.publish', $event) }}">
            @csrf
            @method('PATCH')
            <button class="rounded bg-green-600 px-4 py-2 text-white">
                Publish
            </button>
        </form>
        @elseif ($event->status->value === 'published')
        <form method="POST" action="{{ route('events.cancel', $event) }}">
            @csrf
            @method('PATCH')
            <button class="rounded bg-red-600 px-4 py-2 text-white">
                Cancel Event
            </button>
        </form>
        @endif
    </div>
    @endif
    @endauth
</div>
@endsection