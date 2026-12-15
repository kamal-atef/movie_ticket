@extends('layouts.app') @section('title', $movie->title) @section('content')
    <div class="grid">
        <div>@if($movie->poster_path)<img style="width:100%;max-height:520px;object-fit:cover;border-radius:14px"
        src="{{ asset($movie->poster_path) }}">@endif</div>
        <section class="panel">
            <p class="muted">{{ $movie->genre }} · {{ $movie->rating }} · {{ $movie->duration_minutes }}
                {{ __('messages.minutes') }}</p>
            <h1>{{ $movie->title }}</h1>
            <p>{{ $movie->synopsis }}</p>
            <h2>{{ __('messages.showtimes') }}</h2>@forelse($movie->showtimes as $s)
                <p>{{ $s->auditorium->branch->name }} · {{ $s->auditorium->name }} · {{ $s->starts_at->format('D d M, H:i') }} ·
                    {{ number_format($s->ticket_price, 2) }} EGP <a class="btn"
            href="{{ route('bookings.showtimes', $s) }}">{{ __('messages.book') }}</a></p>@empty<p>
                    {{ __('messages.no_showtimes') }}</p>@endforelse
        </section>
</div>@endsection