<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('app.name', 'Lamme') }}</title>
    @stack('styles')
</head>

<body>
    <header>
        <a href="{{ url('/') }}">{{ config('app.name', 'Lamme') }}</a>
    </header>

    <main>
        @isset($header)
        <header>
            {{ $header }}
        </header>
        @endisset

        {{ $slot }}
    </main>

    @stack('scripts')
</body>

</html>