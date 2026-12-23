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
            align-items: center;
            gap: 26px;
            position: relative
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            flex: 0 0 auto;
            font-weight: 900;
            color: var(--accent);
            font-size: 23px;
            letter-spacing: -.04em
        }

        .brand::before {
            content: '';
            width: 10px;
            height: 19px;
            border-radius: 4px 4px 7px 7px;
            background: linear-gradient(180deg, #ff738b, var(--accent));
            box-shadow: 0 0 16px #ef335655;
            transform: skew(-8deg)
        }

        .spacer {
            flex: 1
        }

        .navmenu {
            flex: 1;
            min-width: 0
        }

        .navmenu summary {
            display: none;
            cursor: pointer;
            list-style: none
        }

        .navcontent {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 7px
        }

        .navcontent form {
            margin: 0;
            display: flex
        }

        .navcontent>a:not(.btn) {
            display: inline-flex;
            align-items: center;
            min-height: 40px;
            padding: 0 11px;
            border-radius: 9px;
            color: var(--muted);
            font-size: .94rem;
            font-weight: 600;
            transition: color .18s ease, background .18s ease
        }

        .navcontent>a:not(.btn):hover,
        .navcontent>a:not(.btn):focus-visible {
            color: var(--text);
            background: color-mix(in srgb, var(--text) 7%, transparent)
        }

        .nav-greeting {
            display: inline-flex;
            align-items: center;
            min-height: 38px;
            margin-inline-start: 7px;
            padding: 0 12px;
            border-inline-start: 1px solid var(--line);
            color: var(--text);
            font-size: .9rem;
            font-weight: 650;
            white-space: nowrap
        }

        .nav-greeting::before {
            content: '•';
            color: #54d6a0;
            margin-inline-end: 8px;
            font-size: 1.2rem
        }

        .navcontent .nav-action {
            min-height: 40px;
            padding: 8px 13px;
            border-radius: 10px;
            font-size: .9rem
        }

        .navcontent .nav-locale {
            min-height: 40px;
            padding: 7px 12px;
            margin-inline-start: 4px
        }

        .admin-section-nav { position: sticky; top: 60px; z-index: 4; border-bottom: 1px solid var(--line); background: color-mix(in srgb, var(--panel) 94%, transparent); backdrop-filter: blur(14px) }
        .admin-section-nav-inner { display: flex; align-items: center; gap: 6px; max-width: 1180px; margin: auto; padding: 9px 22px; overflow-x: auto; scrollbar-width: thin; scrollbar-color: var(--line) transparent }
        .admin-nav-link { flex: 0 0 auto; min-height: 38px; display: inline-flex; align-items: center; padding: 0 12px; border: 1px solid transparent; border-radius: 9px; color: var(--muted); font-size: .88rem; font-weight: 650; white-space: nowrap; transition: color .18s ease, background .18s ease, border-color .18s ease }
        .admin-nav-link:hover { color: var(--text); background: color-mix(in srgb, var(--text) 6%, transparent) }
        .admin-nav-link.is-active { color: var(--text); border-color: color-mix(in srgb, var(--accent) 45%, var(--line)); background: color-mix(in srgb, var(--accent) 13%, var(--panel)) }
        .admin-dashboard-intro { display: flex; align-items: end; justify-content: space-between; gap: 18px; margin-bottom: 22px }
        .admin-dashboard-intro h1 { margin: 0 }
        .admin-dashboard-intro p { margin: 5px 0 0; color: var(--muted) }
        .admin-section-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr)); gap: 14px }
        .admin-section-card { display: flex; flex-direction: column; min-height: 156px; padding: 18px; border: 1px solid var(--line); border-radius: 14px; background: var(--panel); transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease }
        .admin-section-card:hover { transform: translateY(-2px); border-color: color-mix(in srgb, var(--accent) 65%, var(--line)); box-shadow: 0 12px 28px #0002 }
        .admin-section-card-top { display: flex; align-items: center; justify-content: space-between; gap: 12px }
        .admin-section-icon { display: grid; place-items: center; width: 42px; height: 42px; border-radius: 12px; background: color-mix(in srgb, var(--accent) 13%, var(--panel)); color: var(--accent); font-size: 1.18rem; font-weight: 800 }
        .admin-section-arrow { color: var(--muted); font-size: 1.2rem }
        .admin-section-card h2 { margin: 12px 0 3px; font-size: 1.08rem }
        .admin-section-card p { margin: 0; color: var(--muted); font-size: .88rem }
        .admin-dashboard-block { margin-top: 28px }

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

        .movie-detail-grid {
            grid-template-columns: minmax(220px, .85fr) minmax(0, 1.6fr);
            align-items: start
        }

        .movie-poster {
            width: 100%;
            max-height: 520px;
            object-fit: cover;
            border-radius: 14px
        }

        .movie-card-heading { display: grid; gap: 5px; margin-top: 10px }
        .movie-card-heading h3 { margin: 0 }
        .movie-title-row { display: flex; align-items: center; flex-wrap: wrap; gap: 8px 14px }
        .movie-title-row h1 { margin: 0 }
        .movie-rating { display: inline-flex; align-items: center; gap: 6px; width: fit-content; color: var(--text); font-size: .88rem; white-space: nowrap }
        .movie-rating-stars { color: #f5bd45; letter-spacing: .06em; font-size: 1rem }
        .movie-rating strong { font-variant-numeric: tabular-nums }
        .movie-rating-count { color: var(--muted); font-size: .8rem }
        .movie-rate-panel { display: grid; grid-template-columns: minmax(150px, .7fr) minmax(0, 1.3fr); gap: 4px 12px; margin: 16px 0 20px; padding: 14px; border: 1px solid var(--line); border-radius: 12px; background: var(--surface) }
        .movie-rate-heading { grid-column: 1 / -1; display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 4px }
        .movie-rate-heading .movie-rating-stars { letter-spacing: .13em }
        .movie-rate-panel label { margin: 5px 0 2px }
        .star-picker { min-width: 0; margin: 0; padding: 0; border: 0 }
        .star-picker legend { margin: 5px 0 2px; font-size: .92rem }
        .star-picker-options { display: inline-flex; align-items: center; gap: 2px; direction: rtl }
        .star-picker-options input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none }
        .star-picker-options label { margin: 0; color: #68758a; cursor: pointer; font-size: 1.8rem; line-height: 1.2; transition: color .14s ease, transform .14s ease }
        .star-picker-options label:hover, .star-picker-options label:hover ~ label, .star-picker-options input:checked ~ label { color: #f5bd45 }
        .star-picker-options label:hover { transform: translateY(-2px) }
        .star-picker-options input:focus-visible + label { outline: 2px solid var(--accent); outline-offset: 2px; border-radius: 3px }
        .movie-rate-panel textarea { min-height: 46px; resize: vertical }
        .movie-rate-panel button { grid-column: 1 / -1; justify-self: start; margin-top: 8px }
        .movie-rate-login { margin: 14px 0 20px; color: var(--muted) }

        .showtimes-list { display: grid; gap: 10px; margin-top: 14px }
        .showtime-card {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: 14px;
            padding: 12px 14px;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: var(--surface);
            transition: border-color .18s ease, transform .18s ease
        }
        .showtime-card:hover { border-color: var(--accent); transform: translateY(-1px) }
        .showtime-detail { min-width: 0; display: grid; gap: 8px }
        .showtime-place, .showtime-meta { display: flex; align-items: center; flex-wrap: wrap; gap: 8px 12px }
        .showtime-place strong { min-width: 0 }
        .showtime-hall { color: var(--muted); font-size: .88rem; padding: 2px 8px; border: 1px solid var(--line); border-radius: 999px }
        .showtime-meta { color: var(--muted); font-size: .93rem }
        .showtime-time { color: var(--text); font-variant-numeric: tabular-nums }
        .showtime-price { color: var(--accent); font-weight: 800; font-variant-numeric: tabular-nums }
        .showtime-price small { color: var(--muted); font-size: .72rem; letter-spacing: .04em }
        .showtime-action { display: inline-flex; align-items: center; justify-content: center; min-width: 122px; white-space: nowrap }
        .showtime-empty { padding: 14px; border: 1px dashed var(--line); border-radius: 10px }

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

        img,
        video,
        iframe {
            max-width: 100%
        }

        textarea {
            min-height: 110px;
            resize: vertical
        }

        :focus-visible {
            outline: 3px solid #f58ba0;
            outline-offset: 2px
        }

        .pagination {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center
        }

        .pagination a,
        .pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            min-height: 40px;
            padding: 6px 10px;
            border: 1px solid var(--line);
            border-radius: 8px
        }

        .seat-grid {
            overflow-x: auto;
            padding-bottom: 8px;
            -webkit-overflow-scrolling: touch
        }

        .seat-grid .flex {
            flex-wrap: nowrap;
            width: max-content;
            min-width: 100%;
            justify-content: center
        }

        .seat-grid label {
            white-space: nowrap
        }

        .booking-heading { margin-bottom: 18px }
        .booking-heading p { margin: 0 0 6px }
        .booking-heading h1 { margin: 0 }
        .booking-panel { padding: clamp(16px, 3vw, 28px) }
        .cinema-layout { min-width: 0 }
        .screen-stage { display: grid; justify-items: center; gap: 8px; margin: 4px 0 24px; color: var(--muted); font-size: .82rem; letter-spacing: .12em; text-transform: uppercase }
        .screen-surface { width: min(76%, 760px); height: 12px; border-radius: 50% 50% 8px 8px / 90% 90% 10px 10px; background: linear-gradient(90deg, transparent, #ff6c86 14%, var(--accent) 50%, #ff6c86 86%, transparent); box-shadow: 0 8px 22px #ef335644; transform: perspective(180px) rotateX(-9deg) }
        .seat-legend { display: flex; justify-content: center; align-items: center; flex-wrap: wrap; gap: 8px 20px; margin: 0 auto 18px; color: var(--muted); font-size: .86rem }
        .seat-legend > span { display: inline-flex; align-items: center; gap: 7px }
        .legend-seat { display: inline-block; width: 17px; height: 15px; border: 2px solid #74829a; border-bottom-width: 4px; border-radius: 5px 5px 4px 4px; background: #25334a }
        .legend-seat.selected { border-color: #ff8498; background: var(--accent) }
        .legend-seat.unavailable { border-color: #596273; background: #596273; opacity: .48 }
        .legend-seat.premium { border-color: #e6c36a; background: #66501d }
        .seat-map-scroll { max-width: 100%; overflow-x: auto; overscroll-behavior-inline: contain; padding: 10px 4px 18px; scrollbar-color: var(--line) transparent; -webkit-overflow-scrolling: touch }
        .seat-map { display: flex; flex-direction: column; align-items: center; gap: 12px; width: max-content; min-width: 100%; padding: 2px 10px 8px; direction: ltr }
        .seat-row { display: flex; align-items: center; justify-content: center; gap: clamp(5px, .8vw, 11px); width: max-content; min-width: 100% }
        .row-marker { display: grid; place-items: center; flex: 0 0 28px; height: 34px; margin-inline-end: 5px; border-radius: 8px; color: var(--accent); background: color-mix(in srgb, var(--accent) 10%, var(--panel)); font-size: .8rem; font-weight: 800 }
        .seat-option { position: relative; display: grid; justify-items: center; gap: 2px; flex: 0 0 34px; width: 34px; min-height: 43px; margin: 0; cursor: pointer; user-select: none }
        .seat-checkbox { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; clip-path: inset(50%); border: 0 }
        .seat-shape { position: relative; display: block; width: 25px; height: 21px; border: 2px solid #7788a3; border-bottom: 5px solid #7788a3; border-radius: 7px 7px 5px 5px; background: #27354b; transition: background .15s ease, border-color .15s ease, transform .15s ease }
        .seat-shape::before, .seat-shape::after { position: absolute; bottom: -5px; width: 3px; height: 7px; border-radius: 0 0 2px 2px; background: #7788a3; content: '' }
        .seat-shape::before { inset-inline-start: 2px }
        .seat-shape::after { inset-inline-end: 2px }
        .seat-number { color: var(--muted); font-size: .68rem; line-height: 1; font-variant-numeric: tabular-nums }
        .seat-option:hover .seat-shape { border-color: #ff9aaa; background: #4b2634; transform: translateY(-2px) }
        .seat-checkbox:checked + .seat-shape { border-color: #ff9aaa; background: var(--accent); box-shadow: 0 0 0 3px #ef335622 }
        .seat-checkbox:checked + .seat-shape::before, .seat-checkbox:checked + .seat-shape::after { background: #ff9aaa }
        .seat-checkbox:checked ~ .seat-number { color: var(--text); font-weight: 800 }
        .seat-checkbox:focus-visible + .seat-shape { outline: 3px solid #f58ba0; outline-offset: 3px }
        .seat-option.is-unavailable { cursor: not-allowed; opacity: .4 }
        .seat-option.is-unavailable .seat-shape { border-color: #657085; background: #566176 }
        .seat-option.is-premium .seat-shape { border-color: #e6c36a; background: #58451d }
        .seat-option.is-premium .seat-number { color: #e6c36a }
        .seat-option.is-premium .seat-checkbox:checked + .seat-shape { border-color: #ff9aaa; background: var(--accent) }
        .booking-options { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 4px 14px; max-width: 740px; margin: 12px auto 0; padding-top: 20px; border-top: 1px solid var(--line) }
        .booking-options label { align-self: end }
        .booking-options select, .booking-options input { min-width: 0 }
        .booking-submit { grid-column: 1 / -1; justify-self: start; margin-top: 12px; min-width: 150px }

        @media (max-width: 760px) {
            .navin {
                padding: 10px 16px;
                gap: 12px
            }

            .navmenu {
                flex: 0 0 auto;
                margin-inline-start: auto
            }

            .admin-section-nav { top: 54px }
            .admin-section-nav-inner { padding: 8px 12px }
            .admin-nav-link { min-height: 36px; padding-inline: 10px; font-size: .84rem }
            .admin-dashboard-intro { align-items: flex-start; flex-direction: column }

            .navmenu summary {
                display: block;
                padding: 7px 11px;
                border: 1px solid var(--line);
                border-radius: 9px;
                font-weight: 700;
                background: var(--surface)
            }

            .navmenu[open] .navcontent {
                display: flex
            }

            .navcontent {
                display: none;
                position: absolute;
                z-index: 10;
                top: calc(100% + 8px);
                inset-inline: 10px;
                padding: 14px;
                background: var(--panel);
                border: 1px solid var(--line);
                border-radius: 12px;
                box-shadow: 0 14px 35px #0005;
                align-items: stretch;
                flex-direction: column;
                gap: 8px;
                max-height: calc(100dvh - 90px);
                overflow-y: auto
            }

            .navcontent>a,
            .navcontent>span {
                padding: 9px 10px
            }

            .navcontent>a:not(.btn) {
                min-height: 42px;
                color: var(--text)
            }

            .nav-greeting {
                margin: 4px 0;
                border-inline-start: 0;
                border-bottom: 1px solid var(--line);
                border-radius: 0;
                padding: 4px 10px 12px
            }

            .navcontent .nav-locale {
                margin-inline-start: 0
            }

            .navcontent form {
                display: flex;
                width: 100%
            }

            .navcontent form button {
                width: 100%
            }

            .spacer {
                display: none
            }

            .wrap {
                padding: 16px;
                min-height: calc(100vh - 120px)
            }

            .movie-detail-grid {
                grid-template-columns: minmax(0, 1fr)
            }

            .movie-rate-panel { grid-template-columns: minmax(0, 1fr) }
            .movie-rate-heading, .movie-rate-panel button { grid-column: auto }

            .showtime-card { gap: 10px; padding: 12px }
            .showtime-action { min-width: 112px }

            .movie-poster {
                max-height: 420px;
                object-fit: contain;
                background: var(--surface)
            }
            .seat-map-scroll { margin-inline: -4px }
            .seat-map { gap: 10px; padding-inline: 6px }
            .seat-row { gap: 6px }
            .seat-option { flex-basis: 33px; width: 33px }
            .screen-surface { width: 82%; height: 10px }
            .booking-options { grid-template-columns: minmax(0, 1fr); gap: 2px; margin-top: 4px }
            .booking-submit { grid-column: auto; width: 100% }

            .grid {
                gap: 12px
            }

            .card,
            .panel {
                padding: 14px;
                border-radius: 12px
            }

            .card img {
                height: auto;
                aspect-ratio: 3 / 4
            }

            .flex {
                align-items: stretch
            }

            .flex>input,
            .flex>select {
                flex: 1 1 100%;
                width: 100%
            }

            .flex>button,
            .flex>.btn {
                flex: 1 1 auto
            }

            footer {
                padding: 24px 16px
            }
        }

        @media (max-width: 420px) {
            .wrap {
                padding: 12px
            }

            .navin {
                padding-inline: 12px
            }

            .brand {
                font-size: 20px
            }

            .panel,
            .card {
                padding: 12px
            }

            .grid {
                grid-template-columns: minmax(0, 1fr)
            }

            button,
            .btn {
                padding: 10px 12px
            }

            .table td,
            .table th {
                padding: 8px
            }
            .showtime-card { grid-template-columns: minmax(0, 1fr) }
            .showtime-action { width: 100% }
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                transition-duration: .01ms !important
            }
        }
    </style>
</head>

<body>
    <header class="nav">
        <div class="navin">
            <a class="brand" href="{{ route('home') }}">CineStar</a>
            <details class="navmenu">
                <summary>{{ __('messages.menu') }} <span aria-hidden="true">☰</span></summary>
                <div class="navcontent">
                    <a href="{{ route('movies.index') }}">{{ __('messages.movies') }}</a>
                    <a href="{{ route('branches.index') }}">{{ __('messages.branch_directory') }}</a>
                    <a href="{{ route('support.form') }}">{{ __('messages.support') }}</a>
                    @auth
                        <span class="nav-greeting">{{ __('messages.hello') }}، {{ auth()->user()->full_name }}</span>
                        @if (auth()->user()->role === 'customer')
                            <a href="{{ route('bookings.index') }}">{{ __('messages.my_bookings') }}</a>
                            <a href="{{ route('support.tickets') }}">{{ __('messages.my_support_tickets') }}</a>
                        @elseif(auth()->user()->role === 'admin')
                            <a href="{{ route('admin.dashboard') }}">{{ __('messages.dashboard') }}</a>
                            <a href="{{ route('admin.support') }}">{{ __('messages.support_inbox') }}</a>
                            <a href="{{ route('support.cancellations.index') }}">{{ __('cancellations.support_queue') }}</a>
                        @elseif(auth()->user()->role === 'manager')
                            <a href="{{ route('manager.schedules') }}">{{ __('messages.schedules') }}</a>
                            <a href="{{ route('manager.support') }}">{{ __('messages.support_inbox') }}</a>
                        @elseif(auth()->user()->role === 'customer_service')
                            <a href="{{ route('support.desk') }}">{{ __('messages.support_desk') }}</a>
                            <a href="{{ route('support.cancellations.index') }}">{{ __('cancellations.support_queue') }}</a>
                        @elseif(auth()->user()->role === 'cashier')
                            <a href="{{ route('cashier.index') }}">{{ __('messages.cashier') }}</a>
                        @elseif(auth()->user()->role === 'usher')
                            <a href="{{ route('usher.index') }}">{{ __('messages.usher') }}</a>
                        @endif
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button class="secondary nav-action">{{ __('messages.logout') }}</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}">{{ __('messages.login') }}</a>
                        <a class="btn" href="{{ route('register') }}">{{ __('messages.register') }}</a>
                    @endauth
                    <form method="post" action="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
                        @csrf
                        <button class="secondary nav-action nav-locale">{{ app()->getLocale() === 'ar' ? 'EN' : 'عربي' }}</button>
                    </form>
                    <button class="secondary nav-action" id="theme" aria-label="Toggle light or dark mode">◐</button>
                </div>
            </details>
        </div>
    </header>
    @if (request()->routeIs('admin.*'))
        @include('admin.partials.navigation')
    @endif
    <main class="wrap">
        @if (session('success'))
            <div class="alert success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert">
                @foreach ($errors->all() as $e)
                    <div>{{ $e }}</div>
                @endforeach
            </div>
        @endif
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
        const setNavigationMode = () => {
            navMenu.open = !mobileLayout.matches;
        };
        setNavigationMode();
        mobileLayout.addEventListener('change', setNavigationMode);
    </script>
</body>

</html>
