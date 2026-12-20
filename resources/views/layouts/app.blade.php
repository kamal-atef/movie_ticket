<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title', 'CineStar')</title>
    <style>
        :root {
            --bg: #0c1019;
            --panel: #151c29;
            --text: #f4f6fb;
            --muted: #aab4c5;
            --accent: #ef3356;
            --line: #283246;
            --surface: #101622;
            color-scheme: dark
        }

        body.light {
            --bg: #f3f5fa;
            --panel: #fff;
            --text: #172033;
            --muted: #637087;
            --line: #dce2ec;
            --surface: #fff;
            color-scheme: light
        }

        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font: 16px/1.6 system-ui, Segoe UI, Arial;
            min-width: 320px
        }

        a {
            color: inherit;
            text-decoration: none
        }

        .wrap {
            max-width: 1180px;
            margin: auto;
            padding: 22px;
            min-height: calc(100vh - 130px)
        }

        .nav {
            position: sticky;
            top: 0;
            background: var(--panel);
            border-bottom: 1px solid var(--line);
            z-index: 5
        }

        .navin {
            max-width: 1180px;
            margin: auto;
            padding: 12px 22px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 18px;
            position: relative
        }

        .brand {
            font-weight: 900;
            color: var(--accent);
            font-size: 22px
        }

        .spacer {
            flex: 1
        }

        .navmenu { margin-inline-start: auto }
        .navmenu summary { display: none; cursor: pointer; list-style: none }
        .navcontent { display: flex; align-items: center; flex-wrap: wrap; gap: 16px }
        .navcontent form { margin: 0 }

        button,
        .btn {
            background: var(--accent);
            color: white;
            border: 0;
            padding: 10px 15px;
            border-radius: 9px;
            cursor: pointer;
            font-weight: 700;
            min-height: 42px;
            line-height: 1.25;
            touch-action: manipulation
        }

        .btn.secondary,
        button.secondary {
            background: transparent;
            border: 1px solid var(--line);
            color: var(--text)
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--bg);
            color: var(--text);
            font: inherit;
            min-width: 0
        }

        label {
            display: block;
            margin: 9px 0 4px
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(230px, 100%), 1fr));
            gap: 16px
        }

        .movie-detail-grid { grid-template-columns: minmax(220px, .85fr) minmax(0, 1.6fr); align-items: start }
        .movie-poster { width: 100%; max-height: 520px; object-fit: cover; border-radius: 14px }

        .card,
        .panel {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 18px;
            min-width: 0;
            overflow-wrap: anywhere
        }

        .card img {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 9px;
            display: block
        }

        .muted {
            color: var(--muted)
        }

        .alert {
            padding: 12px;
            background: #2b1c25;
            border: 1px solid #743047;
            border-radius: 8px;
            margin: 10px 0
        }

        .success {
            background: #193328;
            border-color: #286c4a
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            display: block;
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch
        }

        .table td,
        .table th {
            padding: 10px;
            border-bottom: 1px solid var(--line);
            text-align: start
        }

        .flex {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap
        }

        h1 {
            font-size: clamp(25px, 4vw, 32px);
            line-height: 1.2;
            overflow-wrap: anywhere
        }

        footer {
            padding: 35px;
            text-align: center;
            color: var(--muted)
        }

        img, video, iframe { max-width: 100% }
        textarea { min-height: 110px; resize: vertical }
        :focus-visible { outline: 3px solid #f58ba0; outline-offset: 2px }
        .pagination { display: flex; flex-wrap: wrap; gap: 8px; align-items: center }
        .pagination a, .pagination span { display: inline-flex; align-items: center; justify-content: center; min-width: 40px; min-height: 40px; padding: 6px 10px; border: 1px solid var(--line); border-radius: 8px }
        .seat-grid { overflow-x: auto; padding-bottom: 8px; -webkit-overflow-scrolling: touch }
        .seat-grid .flex { flex-wrap: nowrap; width: max-content; min-width: 100%; justify-content: center }
        .seat-grid label { white-space: nowrap }

        @media (max-width: 760px) {
            .navin { padding: 10px 16px; gap: 8px }
            .navmenu summary { display: block; padding: 7px 11px; border: 1px solid var(--line); border-radius: 9px; font-weight: 700 }
            .navmenu[open] .navcontent { display: flex }
            .navcontent { display: none; position: absolute; z-index: 10; top: calc(100% + 8px); inset-inline: 10px; padding: 14px; background: var(--panel); border: 1px solid var(--line); border-radius: 12px; box-shadow: 0 14px 35px #0005; align-items: stretch; flex-direction: column; gap: 8px; max-height: calc(100dvh - 90px); overflow-y: auto }
            .navcontent > a, .navcontent > span { padding: 8px 4px }
            .navcontent form { display: flex; width: 100% }
            .navcontent form button { width: 100% }
            .spacer { display: none }
            .wrap { padding: 16px; min-height: calc(100vh - 120px) }
            .movie-detail-grid { grid-template-columns: minmax(0, 1fr) }
            .movie-poster { max-height: 420px; object-fit: contain; background: var(--surface) }
            .grid { gap: 12px }
            .card, .panel { padding: 14px; border-radius: 12px }
            .card img { height: auto; aspect-ratio: 3 / 4 }
            .flex { align-items: stretch }
            .flex > input, .flex > select { flex: 1 1 100%; width: 100% }
            .flex > button, .flex > .btn { flex: 1 1 auto }
            footer { padding: 24px 16px }
        }

        @media (max-width: 420px) {
            .wrap { padding: 12px }
            .navin { padding-inline: 12px }
            .brand { font-size: 20px }
            .panel, .card { padding: 12px }
            .grid { grid-template-columns: minmax(0, 1fr) }
            button, .btn { padding: 10px 12px }
            .table td, .table th { padding: 8px }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; transition-duration: .01ms !important }
        }
    </style>
</head>

<body>
    <header class="nav">
        <div class="navin">
            <a class="brand" href="{{ route('home') }}">CineStar</a>
            <details class="navmenu">
                <summary>{{ __('messages.menu') }} ☰</summary>
                <div class="navcontent">
                    <a href="{{ route('movies.index') }}">{{ __('messages.movies') }}</a>
                    <a href="{{ route('branches.index') }}">{{ __('messages.branch_directory') }}</a>
                    <a href="{{ route('support.form') }}">{{ __('messages.support') }}</a>
                    @auth
                        <span>{{ __('messages.hello') }}، {{ auth()->user()->full_name }}</span>
                        @if(auth()->user()->role === 'customer')
                            <a href="{{ route('bookings.index') }}">{{ __('messages.my_bookings') }}</a>
                            <a href="{{ route('support.tickets') }}">{{ __('messages.my_support_tickets') }}</a>
                        @elseif(auth()->user()->role === 'admin')
                            <a href="{{ route('admin.dashboard') }}">{{ __('messages.dashboard') }}</a>
                            <a href="{{ route('admin.support') }}">{{ __('messages.support_inbox') }}</a>
                        @elseif(auth()->user()->role === 'manager')
                            <a href="{{ route('manager.schedules') }}">{{ __('messages.schedules') }}</a>
                            <a href="{{ route('manager.support') }}">{{ __('messages.support_inbox') }}</a>
                        @elseif(auth()->user()->role === 'customer_service')
                            <a href="{{ route('support.desk') }}">{{ __('messages.support_desk') }}</a>
                        @elseif(auth()->user()->role === 'cashier')
                            <a href="{{ route('cashier.index') }}">{{ __('messages.cashier') }}</a>
                        @elseif(auth()->user()->role === 'usher')
                            <a href="{{ route('usher.index') }}">{{ __('messages.usher') }}</a>
                        @endif
                        <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="secondary">{{ __('messages.logout') }}</button>
                </form>
                    @else
                        <a href="{{ route('login') }}">{{ __('messages.login') }}</a>
                        <a class="btn" href="{{ route('register') }}">{{ __('messages.register') }}</a>
                    @endauth
                    <form method="post" action="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
                @csrf
                <button class="secondary">{{ app()->getLocale() === 'ar' ? 'EN' : 'عربي' }}</button>
            </form>
            <button class="secondary" id="theme" aria-label="Toggle light or dark mode">◐</button>
                </div>
            </details>
        </div>
    </header>
    <main class="wrap">@if(session('success'))
    <div class="alert success">{{ session('success') }}</div>@endif
        @if($errors->any())
            <div class="alert">@foreach($errors->all() as $e)
            <div>{{ $e }}</div>@endforeach
        </div>@endif
        @yield('content')
    </main>
    <footer>CineStar · {{ date('Y') }}</footer>
    <script>
        const b = document.body;
        const t = localStorage.getItem('theme');
        if (t === 'light') b.classList.add('light');
        document.getElementById('theme').onclick = () => {
            b.classList.toggle('light');
            localStorage.setItem('theme', b.classList.contains('light') ? 'light' : 'dark');
        };

        const navMenu = document.querySelector('.navmenu');
        const mobileLayout = window.matchMedia('(max-width: 760px)');
        const setNavigationMode = () => { navMenu.open = !mobileLayout.matches; };
        setNavigationMode();
        mobileLayout.addEventListener('change', setNavigationMode);
    </script>
</body>

</html>
