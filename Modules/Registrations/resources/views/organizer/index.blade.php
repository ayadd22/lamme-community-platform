@extends('communities::layouts.app')

@section('content')
<div class="container">
    <h1>Event Registrations</h1>

    <h2>{{ $event->title }}</h2>

    @if (session('success'))
    <x-alert type="success">
        {{ session('success') }}
    </x-alert>
    @endif

    @if ($errors->any())
    <x-alert type="danger">
        @foreach ($errors->all() as $error)
        <p>{{ $error }}</p>
        @endforeach
    </x-alert>
    @endif

    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Status</th>
                <th>Waitlist Position</th>
                <th>Checked In At</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($registrations as $registration)
            <tr>
                <td>{{ $registration->user->name }}</td>
                <td>{{ $registration->user->email }}</td>
                <td>{{ $registration->status->value }}</td>
                <td>{{ $registration->waitlist_position ?? '-' }}</td>
                <td>{{ $registration->checked_in_at?->format('Y-m-d H:i') ?? '-' }}</td>
                <td>
                    @if ($registration->status->value === 'confirmed')
                    <form
                        method="POST"
                        action="{{ route('organizer.events.registrations.absent', [$event, $registration->user_id]) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit">Mark Absent</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6">No registrations found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{ $registrations->links() }}

    <h2>Check-in</h2>

    <form
        method="POST"
        action="{{ route('organizer.events.check-in', $event) }}">
        @csrf

        <label for="check_in_code">Check-in Code</label>
        <input
            type="text"
            id="check_in_code"
            name="check_in_code"
            value="{{ old('check_in_code') }}"
            required>

        <button type="submit">Check In</button>
    </form>
</div>
@endsection