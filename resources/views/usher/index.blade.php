@extends('layouts.app') @section('content')
    <h1>{{ __('messages.usher') }}</h1>
    <div class="grid">
        @foreach ($bookings as $b)
            <article class="card">
                <h3>{{ $b->showtime->movie->title }}</h3>
                <p>{{ $b->booking_ref }} · {{ $b->showtime->starts_at->format('H:i') }}</p>
                <p>{{ $b->seats->map(fn($x) => $x->seat->row_label . $x->seat->seat_number)->join(', ') }}</p>
                <form method="post" action="{{ route('usher.checkin', $b) }}">
                    @csrf<button>{{ __('messages.check_in') }}</button>
                </form>
            </article>
        @endforeach
    </div>{{ $bookings->links() }}
@endsection
