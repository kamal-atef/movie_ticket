@extends('layouts.app')
@section('title', $branch->name)
@section('content')
<section class="panel">
    <h1>{{ $branch->name }}</h1>
    <p>{{ $branch->address }} · {{ $branch->phone }}</p>
    <p>{{ __('messages.average_rating') }}: {{ number_format((float) $averageRating, 1) }} ★</p>
    <h2>{{ __('messages.branch_hours') }}</h2>
    <div class="grid">
        @foreach($branch->hours as $hours)
            <div class="card"><strong>{{ __('messages.days')[$hours->weekday] }}</strong>
                <p>{{ $hours->is_closed ? __('messages.closed') : substr($hours->opens_at, 0, 5) . ' – ' . substr($hours->closes_at, 0, 5) }}</p>
            </div>
        @endforeach
    </div>
</section>
<section class="panel" style="margin-top:20px">
    <h2>{{ __('messages.branch_reviews') }} · {{ number_format((float) $averageRating, 1) }} ★ ({{ $branch->reviews->count() }})</h2>
    @auth
        @if(auth()->user()->role === 'customer')
            @php($ownReview = $branch->reviews->firstWhere('user_id', auth()->id()))
            <form method="post" action="{{ route('reviews.branch', $branch) }}" class="panel">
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
    @forelse($branch->reviews as $review)
        <article class="card" style="margin-top:12px">
            <strong>{{ $review->user?->full_name ?? __('messages.customer') }}</strong>
            <span>{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
            <p>{{ $review->comment }}</p>
            <small class="muted">{{ $review->updated_at?->format('d/m/Y') }}</small>
        </article>
    @empty
        <p class="muted">{{ __('messages.no_reviews') }}</p>
    @endforelse
</section>
@endsection
