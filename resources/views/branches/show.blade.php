@extends('layouts.app')
@section('title', $branch->name)
@section('content')
    <section class="panel">
        <h1>{{ $branch->name }}</h1>
        <p>{{ $branch->address }} · {{ $branch->phone }}</p>
        <p>{{ __('messages.average_rating') }}: {{ number_format((float) $averageRating, 1) }} ★</p>
        <h2>{{ __('messages.branch_hours') }}</h2>
        <div class="grid">
            @foreach ($branch->hours as $hours)
                <div class="card"><strong>{{ __('messages.days')[$hours->weekday] }}</strong>
                    <p>{{ $hours->is_closed ? __('messages.closed') : substr($hours->opens_at, 0, 5) . ' – ' . substr($hours->closes_at, 0, 5) }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>
    <section class="panel" style="margin-top:20px">
        <h2>{{ __('messages.branch_reviews') }} · {{ number_format((float) $averageRating, 1) }} ★
            ({{ $branch->reviews->count() }})</h2>
        @auth
            @if (auth()->user()->role === 'customer')
                @php($ownReview = $branch->reviews->firstWhere('user_id', auth()->id()))
                <form method="post" action="{{ route('reviews.branch', $branch) }}" class="panel">
                    @csrf
                    <label>{{ __('messages.your_rating') }}
                        <select name="rating" required>
                            @for ($stars = 5; $stars >= 1; $stars--)
                                <option value="{{ $stars }}" @selected(old('rating', $ownReview?->rating ?? 5) == $stars)>{{ $stars }} ★</option>
                            @endfor
                        </select>
                    </label>
                    <label>{{ __('messages.write_review') }}
                        <textarea name="comment" required maxlength="3000">{{ old('comment', $ownReview?->comment) }}</textarea>
                    </label>
                    <button>{{ __('messages.submit_review') }}</button>
                </form>
            @endif
        @else
            <p><a href="{{ route('login') }}">{{ __('messages.login_to_review') }}</a></p>
        @endauth
        @forelse($branch->reviews as $review)
            <article class="card" style="margin-top:12px">
                <strong>{{ $review->user?->full_name ?? __('messages.customer') }}</strong>
                <span>{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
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
                        @if (in_array(auth()->user()->role, ['admin', 'customer_service'], true) ||
                                (auth()->user()->role === 'manager' && (int) auth()->user()->branch_id === (int) $branch->id))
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
