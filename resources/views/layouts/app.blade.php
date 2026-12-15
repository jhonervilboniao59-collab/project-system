<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('queue_settings.shop_name'))</title>
    <link rel="stylesheet" href="{{ asset('css/queue.css') }}">
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('queue.create') }}">{{ config('queue_settings.shop_name') }}</a>

        @hasSection('nav')
            @yield('nav')
        @else
            <nav class="nav-links">
                @auth
                    <span class="nav-user">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-small">Sign out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Sign in</a>
                    <a href="{{ route('register') }}" class="nav-cta">Sign up</a>
                @endauth
            </nav>
        @endif
    </header>
    <main class="wrap">
        @yield('content')
    </main>
    @stack('scripts')
</body>
</html>
