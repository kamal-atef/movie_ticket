<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MovieController extends Controller
{
    public function index(Request $request): View
    {
        $query = Movie::query()->where('active', true)->withAvg('reviews', 'rating')->withCount('reviews');
        if ($request->filled('genre'))
            $query->where('genre', $request->string('genre')->toString());
        if ($request->filled('q'))
            $query->where('title', 'like', '%' . $request->string('q')->toString() . '%');
        $movies = $query->orderByDesc('release_date')->orderBy('title')->paginate(12)->withQueryString();
        $genres = Movie::where('active', true)->distinct()->orderBy('genre')->pluck('genre');
        return view('movies.index', compact('movies', 'genres'));
    }

    public function show(Movie $movie): View
    {
        abort_unless($movie->active, 404);
        $movie->load(['showtimes' => fn($q) => $q->where('status', 'scheduled')->where('starts_at', '>', now())->orderBy('starts_at'), 'showtimes.auditorium.branch', 'reviews.user', 'reviews.likes', 'reviews.replies.user', 'reactions']);
        return view('movies.show', compact('movie'));
    }
}
