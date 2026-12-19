@extends('layouts.app')
@section('title', __('messages.dashboard'))
@section('content')
<h1>{{ __('messages.admin_dashboard') }}</h1>
<nav class="flex">
    @foreach(['branches' => 'branches.index', 'auditoriums' => 'auditoriums.index', 'movies' => 'movies.index', 'showtimes' => 'showtimes.index', 'staff' => 'staff.index', 'schedules' => 'schedules.index', 'support_inbox' => 'support', 'reports' => 'reports', 'bookings' => 'bookings.index', 'trash' => 'trash.index'] as $label => $route)
        <a class="btn secondary" href="{{ route('admin.' . $route) }}">{{ __('messages.' . $label) }}</a>
    @endforeach
</nav>
<div class="grid" style="margin-top:20px">
    @foreach($counts as $label => $count)
        <article class="card"><span>{{ __('messages.' . $label) }}</span><h2>{{ $count }}</h2></article>
    @endforeach
</div>
<h2>{{ __('messages.revenue') }}</h2>
<div class="grid">
    @foreach($periods as $label => $amount)
        <article class="card">{{ __($label) }}<h2>{{ number_format($amount, 2) }} EGP</h2></article>
    @endforeach
</div>
@endsection
