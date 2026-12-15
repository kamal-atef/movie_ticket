@extends('layouts.app') @section('title', __('messages.dashboard')) @section('content')
    <h1>{{ __('messages.admin_dashboard') }}</h1>
    <nav class="flex">
        @foreach(['branches' => 'branches.index', 'auditoriums' => 'auditoriums.index', 'movies' => 'movies.index', 'showtimes' => 'showtimes.index', 'staff' => 'staff.index', 'schedules' => 'schedules.index', 'reports' => 'reports', 'bookings' => 'bookings.index', 'trash' => 'trash.index'] as $k => $v)<a
        class="btn secondary" href="{{ route('admin.' . $v) }}">{{ __('messages.' . $k) }}</a>@endforeach</nav>
    <div class="grid" style="margin-top:20px">@foreach($counts as $k => $n)
        <div class="card"><span>{{ __('messages.' . $k) }}</span>
            <h2>{{ $n }}</h2>
    </div>@endforeach
    </div>
    <h2>{{ __('messages.revenue') }}</h2>
    <div class="grid">@foreach($periods as $k => $v)
        <div class="card">{{ __($k) }}
            <h2>{{ number_format($v, 2) }} EGP</h2>
    </div>@endforeach
</div>@endsection