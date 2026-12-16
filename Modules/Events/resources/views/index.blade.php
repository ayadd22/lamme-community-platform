@extends('communities::layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-6">Upcoming Events</h1>

    @if (session('success'))
    <div class="mb-4 rounded bg-green-100 p-3 text-green-800">
        {{ session('success') }}
    </div>
    @endif

    @forelse ($events as $event)
    <div class="mb-4 rounded-lg border p-5 shadow-sm">
        <h2 class="text-xl font-semibold">
            <a href="{{ route('events.show', $event) }}">
                {{ $event->title }}
            </a>
        </h2>

        <p class="mt-2 text-gray-600">
            {{ $event->description }}
        </p>

        <p class="mt-2 text-sm text-gray-500">
            {{ $event->starts_at->format('Y-m-d H:i') }}
        </p>

        <p class="text-sm text-gray-500">
            {{ $event->community->name }}
        </p>
    </div>
    @empty
    <p>No upcoming events found.</p>
    @endforelse

    {{ $events->links() }}
</div>
@endsection