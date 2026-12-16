@extends('communities::layouts.app')

@section('content')
<div class="container mx-auto max-w-3xl px-4 py-8">
    <h1 class="mb-6 text-3xl font-bold">Edit Event</h1>

    @if ($errors->any())
    <div class="mb-6 rounded bg-red-100 p-4 text-red-700">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('events.update', $event) }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label for="category_id" class="mb-1 block font-medium">Category</label>
            <select id="category_id" name="category_id" class="w-full rounded border p-2">
                <option value="">Uncategorized</option>
                @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $event->category_id) == $category->id)>
                    {{ $category->name }}
                </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="title" class="mb-1 block font-medium">Title</label>
            <input id="title" name="title" type="text" value="{{ old('title', $event->title) }}" required maxlength="255" class="w-full rounded border p-2">
        </div>

        <div>
            <label for="description" class="mb-1 block font-medium">Description</label>
            <textarea id="description" name="description" rows="5" required class="w-full rounded border p-2">{{ old('description', $event->description) }}</textarea>
        </div>

        <div>
            <label for="type" class="mb-1 block font-medium">Event Type</label>
            <select id="type" name="type" required class="w-full rounded border p-2">
                <option value="in_person" @selected(old('type', $event->type->value) === 'in_person')>In Person</option>
                <option value="online" @selected(old('type', $event->type->value) === 'online')>Online</option>
            </select>
        </div>

        <div>
            <label for="visibility" class="mb-1 block font-medium">Visibility</label>
            <select id="visibility" name="visibility" required class="w-full rounded border p-2">
                <option value="public" @selected(old('visibility', $event->visibility->value) === 'public')>Public</option>
                <option value="community_only" @selected(old('visibility', $event->visibility->value) === 'community_only')>Community Only</option>
            </select>
        </div>

        <div>
            <label for="starts_at" class="mb-1 block font-medium">Starts At</label>
            <input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $event->starts_at->format('Y-m-d\TH:i')) }}" required class="w-full rounded border p-2">
        </div>

        <div>
            <label for="ends_at" class="mb-1 block font-medium">Ends At</label>
            <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $event->ends_at->format('Y-m-d\TH:i')) }}" required class="w-full rounded border p-2">
        </div>

        <div>
            <label for="location" class="mb-1 block font-medium">Location (In Person)</label>
            <input id="location" name="location" type="text" value="{{ old('location', $event->location) }}" maxlength="255" class="w-full rounded border p-2">
        </div>

        <div>
            <label for="online_url" class="mb-1 block font-medium">Online URL</label>
            <input id="online_url" name="online_url" type="url" value="{{ old('online_url', $event->online_url) }}" class="w-full rounded border p-2">
        </div>

        <div>
            <label for="capacity" class="mb-1 block font-medium">Capacity</label>
            <input id="capacity" name="capacity" type="number" min="1" value="{{ old('capacity', $event->capacity) }}" required class="w-full rounded border p-2">
        </div>

        <div>
            <label for="cover_image" class="mb-1 block font-medium">Replace Cover Image</label>
            <input id="cover_image" name="cover_image" type="file" accept=".jpg,.jpeg,.png,.webp" class="w-full rounded border p-2">
        </div>

        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-5 py-2 text-white">
                Save Changes
            </button>

            <a href="{{ route('organizer.dashboard') }}" class="rounded border px-5 py-2">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection