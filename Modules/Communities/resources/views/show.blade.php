@extends('communities::layouts.app')

@section('title', $community->name)

@section('content')
<h1>{{ $community->name }}</h1>

<p>{{ $community->description }}</p>

<p>City: {{ $community->city ?? 'Not specified' }}</p>

<p>Owner: {{ $community->owner->name }}</p>

<p>Status: {{ $community->status->value }}</p>

<h2>Members</h2>

<ul>
    @forelse ($community->memberships as $membership)
    <li>
        {{ $membership->user->name }}
        ({{ $membership->role->value }})
    </li>
    @empty
    <li>No members yet.</li>
    @endforelse
</ul>

@can('update', $community)
<a href="{{ route('communities.edit', $community) }}">Edit Community</a>
@endcan

@can('delete', $community)
<form action="{{ route('communities.destroy', $community) }}" method="POST">
    @csrf
    @method('DELETE')
    <button type="submit">Delete Community</button>
</form>
@endcan

@can('join', $community)
<form action="{{ route('communities.join', $community) }}" method="POST">
    @csrf
    <button type="submit">Join Community</button>
</form>
@endcan

@can('leave', $community)
<form action="{{ route('communities.leave', $community) }}" method="POST">
    @csrf
    @method('DELETE')
    <button type="submit">Leave Community</button>
</form>
@endcan

<p>
    <a href="{{ route('communities.index') }}">Back to Communities</a>
</p>
@endsection