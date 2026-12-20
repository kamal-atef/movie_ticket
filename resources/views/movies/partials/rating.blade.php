@php
    $averageRating = $movie->reviews_avg_rating ?? $movie->reviews->avg('rating');
    $reviewCount = $movie->reviews_count ?? $movie->reviews->count();
    $filledStars = $averageRating ? (int) round($averageRating) : 0;
@endphp
<span class="movie-rating" aria-label="{{ __('messages.average_rating') }}: {{ $averageRating ? number_format($averageRating, 1) : '0.0' }} / 5">
    <span class="movie-rating-stars" aria-hidden="true">{{ str_repeat('★', $filledStars) }}{{ str_repeat('☆', 5 - $filledStars) }}</span>
    <strong>{{ $averageRating ? number_format($averageRating, 1) : '—' }}</strong>
    <span class="movie-rating-count">({{ $reviewCount }})</span>
</span>
