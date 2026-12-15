@extends('communities::layouts.app')

@section('title', 'Edit Community')

@section('content')
<h1>Edit Community</h1>

<form action="{{ route('communities.update', $community) }}" method="POST">
    @csrf
    @method('PUT')

    <div>
        <label for="name">Community Name</label>
        <input
            type="text"
            id="name"
            name="name"
            value="{{ old('name', $community->name) }}"
            required>
        @error('name')
        <p class="error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="slug">Slug</label>
        <input
            type="text"
            id="slug"
            name="slug"
            value="{{ old('slug', $community->slug) }}"
            required>
        @error('slug')
        <p class="error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description">Description</label>
        <textarea id="description" name="description">{{ old('description', $community->description) }}</textarea>
        @error('description')
        <p class="error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="city">City</label>
        <input
            type="text"
            id="city"
            name="city"
            value="{{ old('city', $community->city) }}">
        @error('city')
        <p class="error">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit">Update Community</button>
</form>

<p>
    <a href="{{ route('communities.show', $community) }}">Cancel</a>
</p>
@endsection