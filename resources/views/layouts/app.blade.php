<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Smart Campus') — {{ config('app.name', 'Smart Campus') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="app-shell" id="app-shell">
    <aside class="sidebar" id="sidebar" aria-label="Menu samping">
        <a href="{{ route('dashboard') }}" class="brand">Smart Campus</a>
        <nav>
            <ul class="nav">
                @php $role = auth()->user()->roleCode(); @endphp
                @include('layouts.nav', ['role' => $role])
            </ul>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="btn secondary menu-toggle" id="menu-toggle" aria-label="Buka menu" aria-expanded="false" type="button">☰ Menu</button>
            <div class="row between" style="flex:1">
                <strong>@yield('title', 'Smart Campus')</strong>
                <div class="user">
                    <a href="{{ route('notifikasi') }}" aria-label="Notifikasi, {{ $unreadCount ?? 0 }} belum dibaca">
                        Notifikasi (<span id="notif-badge" aria-live="polite">{{ $unreadCount ?? 0 }}</span>)
                    </a>
                    <span>{{ auth()->user()->name }} — {{ auth()->user()->roleLabel() }}</span>
                    <form method="POST" action="{{ route('logout') }}" style="display:inline">
                        @csrf
                        <button class="btn secondary" type="submit">Keluar</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="content" id="main">
            @if (session('success'))
                <div class="flash success" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="flash error" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="flash error" role="alert">
                    <ul style="margin:0;padding-left:18px">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div id="toast-region" aria-live="polite" aria-atomic="true"></div>
<script src="{{ asset('js/vendor/gsap.min.js') }}" defer></script>
<script src="{{ asset('js/vendor/ScrollTrigger.min.js') }}" defer></script>
<script src="{{ asset('js/app.js') }}" defer></script>
<script src="{{ asset('js/gsap-animations.js') }}" defer></script>
@stack('scripts')
</body>
</html>
