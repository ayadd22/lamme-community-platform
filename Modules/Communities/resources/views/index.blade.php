@extends('communities::layouts.app')

@section('title', 'All Communities')

@section('content')
<h1>Communities</h1>

<p>
    <a href="{{ route('communities.create') }}">Create Community</a>
</p>

@forelse ($communities as $community)
<article style="background: white; padding: 20px; margin-bottom: 15px; border-radius: 8px;">
    <h2>
        <a href="{{ route('communities.show', $community) }}">
            {{ $community->name }}
        </a>
    </h2>

    <p>{{ $community->description }}</p>

    <p>City: {{ $community->city ?? 'Not specified' }}</p>

    <p>Owner: {{ $community->owner->name }}</p>

    <p>Status: {{ $community->status->value }}</p>
</article>
@empty
<p>No communities found.</p>
@endforelse

{{ $communities->links() }}
@endsection