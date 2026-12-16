<x-layouts.app :title="$title ?? 'Organizer Dashboard'">
    <x-slot:header>
        <h1>Organizer Dashboard</h1>
        <p>Manage your events and community activities.</p>
    </x-slot:header>

    <nav>
        <a href="{{ url('/') }}">Home</a>
        <span>Organizer Panel</span>
    </nav>

    <section>
        {{ $slot }}
    </section>
</x-layouts.app>