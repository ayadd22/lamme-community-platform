@extends('communities::layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-3xl font-bold">Organizer Dashboard</h1>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded bg-red-600 px-4 py-2 text-white">
                Logout
            </button>
        </form>

        <a href="{{ route('events.create') }}"
            class="rounded bg-blue-600 px-5 py-2 text-white">
            Create Event
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse">
            <thead>
                <tr class="border-b text-left">
                    <th class="p-3">Event</th>
                    <th class="p-3">Community</th>
                    <th class="p-3">Category</th>
                    <th class="p-3">Date</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($events as $event)
                <tr class="border-b">
                    <td class="p-3">{{ $event->title }}</td>
                    <td class="p-3">{{ $event->community->name }}</td>
                    <td class="p-3">{{ $event->category?->name ?? 'Uncategorized' }}</td>
                    <td class="p-3">{{ $event->starts_at->format('Y-m-d H:i') }}</td>
                    <td class="p-3">{{ ucfirst($event->status->value) }}</td>
                    <td class="p-3">
                        <div class="flex gap-3">
                            @if ($event->status->value === 'published')
                            <a href="{{ route('events.show', $event) }}" class="text-blue-600 underline">View</a>
                            @endif

                            <a href="{{ route('events.edit', $event) }}" class="text-blue-600 underline">Edit</a>

                            @if ($event->status->value === 'draft')
                            <form method="POST" action="{{ route('events.publish', $event) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="text-green-600 underline">
                                    Publish
                                </button>
                            </form>
                            @endif

                            <a href="{{ route('events.edit', $event) }}"
                                class="text-blue-600 underline">
                                Edit
                            </a>
                            <a href="{{ route('organizer.events.registrations', $event) }}" class="text-blue-600 underline">Registrations</a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="p-3 text-center">
                        You haven't created any events yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $events->links() }}
    </div>
</div>
@endsection