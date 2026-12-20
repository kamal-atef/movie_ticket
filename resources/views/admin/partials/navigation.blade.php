@php
    $adminNavigation = [
        ['key' => 'dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
        ['key' => 'branches', 'route' => 'admin.branches.index', 'active' => 'admin.branches.*'],
        ['key' => 'auditoriums', 'route' => 'admin.auditoriums.index', 'active' => 'admin.auditoriums.*'],
        ['key' => 'movies', 'route' => 'admin.movies.index', 'active' => 'admin.movies.*'],
        ['key' => 'showtimes', 'route' => 'admin.showtimes.index', 'active' => 'admin.showtimes.*'],
        ['key' => 'staff', 'route' => 'admin.staff.index', 'active' => 'admin.staff.*'],
        ['key' => 'schedules', 'route' => 'admin.schedules.index', 'active' => 'admin.schedules.*'],
        ['key' => 'bookings', 'route' => 'admin.bookings.index', 'active' => 'admin.bookings.*'],
        ['key' => 'support_inbox', 'route' => 'admin.support', 'active' => 'admin.support'],
        ['key' => 'reports', 'route' => 'admin.reports', 'active' => 'admin.reports'],
        ['key' => 'trash', 'route' => 'admin.trash.index', 'active' => 'admin.trash.*'],
    ];
@endphp
<nav class="admin-section-nav" aria-label="{{ __('messages.admin_dashboard') }}">
    <div class="admin-section-nav-inner">
        @foreach ($adminNavigation as $item)
            <a href="{{ route($item['route']) }}" @class(['admin-nav-link', 'is-active' => request()->routeIs($item['active'])])
                @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                {{ __('messages.' . $item['key']) }}
            </a>
        @endforeach
    </div>
</nav>
