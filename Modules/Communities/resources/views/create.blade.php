@extends('communities::layouts.app')

@section('title', 'Create Community')

@section('content')
<h1>Create Community</h1>

<form action="{{ route('communities.store') }}" method="POST">
    @csrf

    <div>
        <label for="name">Community Name</label>
        <input
            type="text"
            id="name"
            name="name"
            value="{{ old('name') }}"
            required>
        @error('name')
        <p class="error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description">Description</label>
        <textarea
            id="description"
            name="description">{{ old('description') }}</textarea>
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
            value="{{ old('city') }}">
        @error('city')
        <p class="error">{{ $message }}</p>
        @enderror
    </div>

    <button type="submit">Create Community</button>
</form>

<p>
    <a href="{{ route('communities.index') }}">Back to Communities</a>
</p>
@endsection