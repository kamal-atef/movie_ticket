@extends('layouts.app') @section('title', __('messages.my_bookings')) @section('content')
<h1>{{ __('messages.my_bookings') }}</h1>
<div class="grid">
    @forelse($bookings as $b)
        <article class="card">
            <h3>{{ $b->showtime->movie->title }}</h3>
            <p>{{ $b->booking_ref }} · {{ $b->showtime->starts_at->format('d/m/Y H:i') }}</p>
            <p>{{ __('messages.status') }}: {{ $b->status }} · {{ number_format($b->total_amount, 2) }} EGP</p><a
                class="btn" href="{{ route('bookings.invoice', $b->booking_ref) }}">{{ __('messages.invoice') }}</a>
    </article>@empty<p>{{ __('messages.no_bookings') }}</p>
    @endforelse
</div>{{ $bookings->links() }}@endsection
