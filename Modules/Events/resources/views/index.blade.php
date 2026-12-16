@extends('communities::layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-6">Upcoming Events</h1>

    @if (session('success'))
    <div class="mb-4 rounded bg-green-100 p-3 text-green-800">
        {{ session('success') }}
    </div>
    @endif

    <form method="GET" action="{{ route('events.index') }}" class="mb-8 rounded-lg border p-5">
        <h2 class="mb-4 text-xl font-semibold">Filter Events</h2>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="type" class="mb-1 block">Event Type</label>
                <select name="type" id="type" class="w-full rounded border p-2">
                    <option value="">All Types</option>
                    <option value="in_person" @selected(request('type')==='in_person' )>
                        In Person
                    </option>
                    <option value="online" @selected(request('type')==='online' )>
                        Online
                    </option>
                </select>
            </div>

            <div>
                <label for="community_id" class="mb-1 block">Community</label>
                <select name="community_id" id="community_id" class="w-full rounded border p-2">
                    <option value="">All Communities</option>
                    @foreach ($communities as $community)
                    <option value="{{ $community->id }}"
                        @selected((string) request('community_id')===(string) $community->id)>
                        {{ $community->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="category_id" class="mb-1 block">Category</label>
                <select name="category_id" id="category_id" class="w-full rounded border p-2">
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                    <option value="{{ $category->id }}"
                        @selected((string) request('category_id')===(string) $category->id)>
                        {{ $category->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="date_from" class="mb-1 block">From Date</label>
                <input type="date" name="date_from" id="date_from"
                    value="{{ request('date_from') }}"
                    class="w-full rounded border p-2">
            </div>

            <div>
                <label for="date_to" class="mb-1 block">To Date</label>
                <input type="date" name="date_to" id="date_to"
                    value="{{ request('date_to') }}"
                    class="w-full rounded border p-2">
            </div>
        </div>

        <div class="mt-4 flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white">
                Apply Filters
            </button>

            <a href="{{ route('events.index') }}"
                class="rounded border px-4 py-2">
                Clear Filters
            </a>
        </div>
    </form>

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

    <div class="mt-6">
        {{ $events->links() }}
    </div>
</div>
@endsection