@extends('layouts.app')
@section('title', $movie->title)
@section('content')
<div class="grid">
    <div>
        @if($movie->poster_path)
            <img style="width:100%;max-height:520px;object-fit:cover;border-radius:14px" src="{{ asset($movie->poster_path) }}" alt="{{ $movie->title }}">
        @endif
    </div>
    <section class="panel">
        <p class="muted">{{ $movie->genre }} · {{ $movie->rating }} · {{ $movie->duration_minutes }} {{ __('messages.minutes') }}</p>
        <h1>{{ $movie->title }}</h1>
        <p>{{ $movie->synopsis }}</p>
        <h2>{{ __('messages.showtimes') }}</h2>
        @forelse($movie->showtimes as $showtime)
            <p>{{ $showtime->auditorium->branch->name }} · {{ $showtime->auditorium->name }} · {{ $showtime->starts_at->format('D d M, H:i') }} · {{ number_format($showtime->ticket_price, 2) }} EGP
                @auth
                    <a class="btn" href="{{ route('bookings.showtimes', $showtime) }}">{{ __('messages.book') }}</a>
                @else
                    <a class="btn" href="{{ route('login') }}">{{ __('messages.login') }}</a>
                @endauth
            </p>
        @empty
            <p>{{ __('messages.no_showtimes') }}</p>
        @endforelse
    </section>
</div>
<section class="panel" style="margin-top:20px">
    <h2>{{ __('messages.reviews') }} · {{ number_format((float) $movie->reviews->avg('rating'), 1) }} ★ ({{ $movie->reviews->count() }})</h2>
    @auth
        @if(auth()->user()->role === 'customer')
            @php($ownReview = $movie->reviews->firstWhere('user_id', auth()->id()))
            <form method="post" action="{{ route('reviews.movie', $movie) }}" class="panel">
                @csrf
                <label>{{ __('messages.your_rating') }}
                    <select name="rating" required>
                        @for($stars = 5; $stars >= 1; $stars--)
                            <option value="{{ $stars }}" @selected(old('rating', $ownReview?->rating ?? 5) == $stars)>{{ $stars }} ★</option>
                        @endfor
                    </select>
                </label>
                <label>{{ __('messages.write_review') }}<textarea name="comment" required maxlength="3000">{{ old('comment', $ownReview?->comment) }}</textarea></label>
                <button>{{ __('messages.submit_review') }}</button>
            </form>
        @endif
    @else
        <p><a href="{{ route('login') }}">{{ __('messages.login_to_review') }}</a></p>
    @endauth
    @forelse($movie->reviews as $review)
        <article class="card" style="margin-top:12px">
            <strong>{{ $review->user?->full_name ?? __('messages.customer') }}</strong>
            <span aria-label="{{ $review->rating }} {{ __('messages.stars') }}">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
            <p>{{ $review->comment }}</p>
            <small class="muted">{{ $review->updated_at?->format('d/m/Y') }}</small>
        </article>
    @empty
        <p class="muted">{{ __('messages.no_reviews') }}</p>
    @endforelse
</section>
@endsection
