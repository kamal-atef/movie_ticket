<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Movie;
use App\Models\Review;
use App\Models\Seat;
use App\Models\SeatHold;
use App\Models\Showtime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function movies(Request $request): JsonResponse
    {
        $query = Movie::where('active', true)->withAvg('reviews', 'rating')->withCount('reviews');
        if ($request->filled('q')) $query->where('title', 'like', '%' . $request->string('q') . '%');
        if ($request->filled('genre')) $query->where('genre', $request->string('genre')->toString());
        $items = $query->orderByDesc('release_date')->orderBy('title')->paginate(min(max($request->integer('per_page', 12), 1), 50));
        return response()->json($items);
    }

    public function movie(Movie $movie): JsonResponse
    {
        abort_unless($movie->active, 404);
        $movie->load(['showtimes' => fn ($q) => $q->where('status', 'scheduled')->where('starts_at', '>', now())->whereHas('auditorium', fn ($hall) => $hall->where('active', true)->whereHas('branch', fn ($branch) => $branch->where('active', true)))->orderBy('starts_at'), 'showtimes.auditorium.branch']);
        $reviews = Review::with(['user:id,full_name', 'replies.user:id,full_name'])->where('reviewable_type', $movie->getMorphClass())->where('reviewable_id', $movie->id)->latest()->get();

        return response()->json(['data' => [
            'id' => $movie->id, 'title' => $movie->title, 'title_ar' => $movie->title_ar,
            'synopsis' => $movie->synopsis, 'synopsis_ar' => $movie->synopsis_ar,
            'genre' => $movie->genre, 'language' => $movie->language, 'rating' => $movie->rating,
            'duration_minutes' => $movie->duration_minutes, 'release_date' => $movie->release_date,
            'poster_url' => $movie->poster_path ? (str_starts_with($movie->poster_path, 'http://') || str_starts_with($movie->poster_path, 'https://') ? $movie->poster_path : asset($movie->poster_path)) : null, 'trailer_url' => $movie->trailer_url,
            'average_rating' => (float) $movie->reviews()->avg('rating'), 'review_count' => $reviews->count(),
            'likes' => $movie->reactions()->where('reaction', 'like')->count(),
            'dislikes' => $movie->reactions()->where('reaction', 'dislike')->count(),
            'showtimes' => $movie->showtimes->map(fn ($show) => $this->showtimeData($show)),
            'reviews' => $reviews->map(fn ($review) => $this->reviewData($review)),
        ]]);
    }

    public function branches(): JsonResponse
    {
        $branches = Branch::where('active', true)->withAvg('reviews', 'rating')->withCount('reviews')->orderBy('name')->paginate(20);
        return response()->json($branches);
    }

    public function branch(Branch $branch): JsonResponse
    {
        abort_unless($branch->active, 404);
        $branch->load(['hours' => fn ($q) => $q->orderBy('weekday')]);
        $reviews = Review::with(['user:id,full_name', 'replies.user:id,full_name'])->where('reviewable_type', $branch->getMorphClass())->where('reviewable_id', $branch->id)->latest()->get();
        $shows = Showtime::with(['movie', 'auditorium'])->whereHas('auditorium', fn ($q) => $q->where('active', true)->where('branch_id', $branch->id))->where('status', 'scheduled')->where('starts_at', '>', now())->orderBy('starts_at')->get();

        return response()->json(['data' => [
            'id' => $branch->id, 'name' => $branch->name, 'address' => $branch->address, 'phone' => $branch->phone,
            'average_rating' => (float) $branch->reviews()->avg('rating'), 'review_count' => $reviews->count(),
            'hours' => $branch->hours, 'showtimes' => $shows->map(fn ($show) => $this->showtimeData($show)),
            'reviews' => $reviews->map(fn ($review) => $this->reviewData($review)),
        ]]);
    }

    public function showtime(Showtime $showtime): JsonResponse
    {
        $showtime->load(['movie', 'auditorium.branch']);
        abort_unless($showtime->status === 'scheduled' && $showtime->starts_at->isFuture() && $showtime->auditorium->active && $showtime->auditorium->branch->active, 404);
        $held = SeatHold::where('showtime_id', $showtime->id)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->pluck('seat_id')->all();
        $seats = Seat::where('auditorium_id', $showtime->auditorium_id)->where('active', true)->orderBy('row_label')->orderBy('seat_number')->get();

        return response()->json(['data' => $this->showtimeData($showtime) + [
            'seats' => $seats->map(fn ($seat) => [
                'id' => $seat->id, 'row' => $seat->row_label, 'number' => $seat->seat_number,
                'type' => $seat->seat_type, 'available' => !in_array($seat->id, $held),
                'price' => round((float) $showtime->ticket_price * ($seat->seat_type === 'premium' ? 1.25 : 1), 2),
            ]),
        ]]);
    }

    public function showtimes(Request $request): JsonResponse
    {
        $request->validate(['date' => ['nullable', 'date'], 'movie_id' => ['nullable', 'integer'], 'branch_id' => ['nullable', 'integer'], 'per_page' => ['nullable', 'integer', 'min:1', 'max:50']]);
        $query = Showtime::with(['movie', 'auditorium.branch'])->where('status', 'scheduled')->where('starts_at', '>', now())
            ->whereHas('auditorium', fn ($q) => $q->where('active', true)->whereHas('branch', fn ($branch) => $branch->where('active', true)));
        if ($request->filled('movie_id')) $query->where('movie_id', $request->integer('movie_id'));
        if ($request->filled('branch_id')) $query->whereHas('auditorium', fn ($q) => $q->where('branch_id', $request->integer('branch_id')));
        if ($request->filled('date')) $query->whereDate('starts_at', $request->date('date'));
        return response()->json($query->orderBy('starts_at')->paginate(min(max($request->integer('per_page', 20), 1), 50)));
    }

    private function showtimeData(Showtime $show): array
    {
        return [
            'id' => $show->id, 'movie_id' => $show->movie_id, 'movie' => $show->movie?->title,
            'branch_id' => $show->auditorium?->branch?->id, 'branch' => $show->auditorium?->branch?->name,
            'auditorium_id' => $show->auditorium_id, 'auditorium' => $show->auditorium?->name,
            'starts_at' => $show->starts_at, 'ends_at' => $show->ends_at, 'ticket_price' => $show->ticket_price,
            'currency' => 'EGP', 'status' => $show->status,
        ];
    }

    private function reviewData(Review $review): array
    {
        return [
            'id' => $review->id, 'user' => $review->user?->full_name, 'rating' => $review->rating,
            'comment' => $review->comment, 'likes' => $review->likes()->count(), 'created_at' => $review->created_at,
            'replies' => $review->replies->map(fn ($reply) => ['id' => $reply->id, 'user' => $reply->user?->full_name, 'body' => $reply->body, 'created_at' => $reply->created_at]),
        ];
    }
}
