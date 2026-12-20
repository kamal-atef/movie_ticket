@extends('layouts.app')
@section('title', __('messages.dashboard'))
@section('content')
    @php
        $sections = [
            ['key' => 'branches', 'route' => 'admin.branches.index', 'icon' => '⌖'],
            ['key' => 'auditoriums', 'route' => 'admin.auditoriums.index', 'icon' => '▦'],
            ['key' => 'movies', 'route' => 'admin.movies.index', 'icon' => '▶'],
            ['key' => 'showtimes', 'route' => 'admin.showtimes.index', 'icon' => '◷'],
            ['key' => 'staff', 'route' => 'admin.staff.index', 'icon' => '♙'],
            ['key' => 'schedules', 'route' => 'admin.schedules.index', 'icon' => '▤'],
            ['key' => 'bookings', 'route' => 'admin.bookings.index', 'icon' => '▣'],
            ['key' => 'support_inbox', 'route' => 'admin.support', 'icon' => '?'],
            ['key' => 'reports', 'route' => 'admin.reports', 'icon' => '↗'],
            ['key' => 'trash', 'route' => 'admin.trash.index', 'icon' => '⌫'],
        ];
    @endphp

    <section class="admin-dashboard-intro">
        <div>
            <h1>{{ __('messages.admin_dashboard') }}</h1>
            <p>{{ __('messages.admin_dashboard_subtitle') }}</p>
        </div>
    </section>

    <section class="admin-section-grid" aria-label="{{ __('messages.admin_sections') }}">
        @foreach ($sections as $section)
            <a class="admin-section-card" href="{{ route($section['route']) }}">
                <span class="admin-section-card-top">
                    <span class="admin-section-icon" aria-hidden="true">{{ $section['icon'] }}</span>
                    <span class="admin-section-arrow" aria-hidden="true">{{ app()->getLocale() === 'ar' ? '←' : '→' }}</span>
                </span>
                <h2>{{ __('messages.' . $section['key']) }}</h2>
                <p>{{ __('messages.admin_section_' . $section['key']) }}</p>
            </a>
        @endforeach
    </section>

    <section class="admin-dashboard-block">
        <h2>{{ __('messages.overview') }}</h2>
        <div class="grid">
            @foreach ($counts as $label => $count)
                <article class="card"><span>{{ __('messages.' . $label) }}</span>
                    <h2>{{ $count }}</h2>
                </article>
            @endforeach
        </div>
    </section>

    <section class="admin-dashboard-block">
        <h2>{{ __('messages.revenue') }}</h2>
        <div class="grid">
            @foreach ($periods as $label => $amount)
                <article class="card">{{ __($label) }}<h2>{{ number_format($amount, 2) }} EGP</h2></article>
            @endforeach
        </div>
    </section>
@endsection
