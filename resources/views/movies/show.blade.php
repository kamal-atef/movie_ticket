@extends('layouts.app')
@section('title', $movie->title)
@section('content')
    <div class="grid movie-detail-grid">
        <div>
            @if ($movie->poster_path)
                <img class="movie-poster" src="{{ asset($movie->poster_path) }}" alt="{{ $movie->title }}">
            @endif
        </div>
        <section class="panel">
            <p class="muted">{{ $movie->genre }} · {{ $movie->rating }} · {{ $movie->duration_minutes }}
                {{ __('messages.minutes') }}</p>
            <div class="movie-title-row">
                <h1>{{ app()->getLocale() === 'ar' && $movie->title_ar ? $movie->title_ar : $movie->title }}</h1>
                @include('movies.partials.rating', ['movie' => $movie])
            </div>
            <p>{{ $movie->synopsis }}</p>
            @php
                $likes = $movie->reactions->where('reaction', 'like')->count();
                $dislikes = $movie->reactions->where('reaction', 'dislike')->count();
                $myReaction =
                    auth()->user()?->role === 'customer'
                        ? $movie->reactions->firstWhere('user_id', auth()->id())?->reaction
                        : null;
            @endphp
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:16px 0">
                <span>{{ __('messages.movie_likes') }}: {{ $likes }} · {{ __('messages.movie_dislikes') }}:
                    {{ $dislikes }}</span>
                @auth
                    @if (auth()->user()->role === 'customer')
                        <form method="post" action="{{ route('movies.reaction', $movie) }}" style="display:flex;gap:8px">
                            @csrf
                            <button name="reaction" value="like"
                                @if ($myReaction === 'like') aria-pressed="true" @endif>👍
                                {{ __('messages.like') }}</button>
                            <button name="reaction" value="dislike"
                                @if ($myReaction === 'dislike') aria-pressed="true" @endif>👎
                                {{ __('messages.dislike') }}</button>
                        </form>
                    @endif
                @else
                    <a href="{{ route('login') }}">{{ __('messages.login_to_react') }}</a>
                @endauth
            </div>
            @auth
                @if (auth()->user()->role === 'customer')
                    @php($ownReview = $movie->reviews->firstWhere('user_id', auth()->id()))
                    <form method="post" action="{{ route('reviews.movie', $movie) }}" class="movie-rate-panel">
                        @csrf
                        <div class="movie-rate-heading">
                            <strong>{{ __('messages.your_rating') }}</strong>
                        </div>
                        <fieldset class="star-picker">
                            <legend>{{ __('messages.your_rating') }}</legend>
                            <div class="star-picker-options">
                                @for ($stars = 5; $stars >= 1; $stars--)
                                    <input id="movie-rating-{{ $stars }}" type="radio" name="rating" value="{{ $stars }}" required @checked(old('rating', $ownReview?->rating ?? 5) == $stars)>
                                    <label for="movie-rating-{{ $stars }}" title="{{ $stars }} {{ __('messages.stars') }}" aria-label="{{ $stars }} {{ __('messages.stars') }}">★</label>
                                @endfor
                            </div>
                        </fieldset>
                        <label for="movie-comment">{{ __('messages.write_review') }}</label>
                        <textarea id="movie-comment" name="comment" required minlength="3" maxlength="3000" rows="2">{{ old('comment', $ownReview?->comment) }}</textarea>
                        <button>{{ __('messages.submit_review') }}</button>
                    </form>
                @endif
            @else
                <p class="movie-rate-login"><a href="{{ route('login') }}">{{ __('messages.login_to_review') }}</a></p>
            @endauth
            <h2>{{ __('messages.showtimes') }}</h2>
            <div class="showtimes-list">
                @forelse($movie->showtimes as $showtime)
                    <article class="showtime-card">
                        <div class="showtime-detail">
                            <div class="showtime-place">
                                <strong>{{ $showtime->auditorium->branch->name }}</strong>
                                <span class="showtime-hall">{{ $showtime->auditorium->name }}</span>
                            </div>
                            <div class="showtime-meta">
                                <time class="showtime-time" datetime="{{ $showtime->starts_at->toIso8601String() }}">
                                    {{ $showtime->starts_at->format('D d M, H:i') }}
                                </time>
                                <span class="showtime-price">{{ number_format($showtime->ticket_price, 2) }} <small>EGP</small></span>
                            </div>
                        </div>
                        @auth
                            <a class="btn showtime-action" href="{{ route('bookings.showtimes', $showtime) }}">{{ __('messages.book') }}</a>
                        @else
                            <a class="btn showtime-action" href="{{ route('login') }}">{{ __('messages.login') }}</a>
                        @endauth
                    </article>
                @empty
                    <p class="showtime-empty muted">{{ __('messages.no_showtimes') }}</p>
                @endforelse
            </div>
        </section>
    </div>
    <section class="panel" style="margin-top:20px">
        <h2>{{ __('messages.reviews') }} · {{ number_format((float) $movie->reviews->avg('rating'), 1) }} ★
            ({{ $movie->reviews->count() }})</h2>
        @forelse($movie->reviews as $review)
            <article class="card" style="margin-top:12px">
                <strong>{{ $review->user?->full_name ?? __('messages.customer') }}</strong>
                <span
                    aria-label="{{ $review->rating }} {{ __('messages.stars') }}">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                <p>{{ $review->comment }}</p>
                <small class="muted">{{ $review->updated_at?->format('d/m/Y') }}</small>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:10px">
                    <span>{{ __('messages.comment_likes') }}: {{ $review->likes->count() }}</span>
                    @auth
                        @if (auth()->user()->role === 'customer')
                            @php($liked = $review->likes->contains('user_id', auth()->id()))
                            <form method="post" action="{{ route('reviews.like', $review) }}">
                                @csrf
                                <button>{{ $liked ? __('messages.unlike_comment') : __('messages.like_comment') }} ·
                                    {{ $review->likes->count() }}</button>
                            </form>
                        @endif
                        @if (in_array(auth()->user()->role, ['admin', 'manager', 'customer_service'], true))
                            <form method="post" action="{{ route('reviews.reply', $review) }}"
                                style="display:flex;gap:8px;flex:1;min-width:240px">
                                @csrf
                                <input name="body" required minlength="2" maxlength="2000"
                                    placeholder="{{ __('messages.reply_to_comment') }}">
                                <button>{{ __('messages.reply') }}</button>
                            </form>
                            <form method="post" action="{{ route('reviews.delete', $review) }}"
                                onsubmit="return confirm('{{ __('messages.confirm_delete_comment') }}')">
                                @csrf @method('DELETE')
                                <button class="btn danger">{{ __('messages.delete_comment') }}</button>
                            </form>
                        @endif
                    @endauth
                </div>
                @foreach ($review->replies as $reply)
                    <div class="card" style="margin:10px 0 0 18px">
                        <strong>{{ $reply->user?->full_name ?? __('messages.staff') }}</strong>
                        <p>{{ $reply->body }}</p>
                        <small class="muted">{{ $reply->created_at?->format('d/m/Y H:i') }}</small>
                    </div>
                @endforeach
            </article>
        @empty
            <p class="muted">{{ __('messages.no_reviews') }}</p>
        @endforelse
    </section>
@endsection
