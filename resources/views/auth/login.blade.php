@extends('communities::layouts.app')

@section('content')
<div class="container mx-auto max-w-md px-4 py-10">
    <h1 class="mb-6 text-2xl font-bold">Login</h1>

    @if ($errors->any())
    <div class="mb-4 text-red-600">
        {{ $errors->first() }}
    </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="mb-4">
            <label for="email">Email</label>
            <input id="email" name="email" type="email"
                value="{{ old('email') }}" required
                class="w-full rounded border p-2">
        </div>

        <div class="mb-4">
            <label for="password">Password</label>
            <input id="password" name="password" type="password"
                required class="w-full rounded border p-2">
        </div>

        <button type="submit"
            class="rounded bg-blue-600 px-5 py-2 text-white">
            Login
        </button>
    </form>
</div>
@endsection