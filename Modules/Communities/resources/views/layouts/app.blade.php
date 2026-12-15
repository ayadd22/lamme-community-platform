<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Communities')</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 30px;
            background: #f5f5f5;
            color: #333;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        a {
            color: #2563eb;
            text-decoration: none;
        }

        button {
            cursor: pointer;
            padding: 8px 14px;
        }

        .message {
            padding: 12px;
            margin-bottom: 15px;
            background: #dcfce7;
            border-radius: 5px;
        }

        .error {
            color: #dc2626;
        }
    </style>
</head>

<body>
    <main class="container">
        @if (session('success'))
        <div class="message">
            {{ session('success') }}
        </div>
        @endif

        @yield('content')
    </main>
</body>

</html>