<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $query = Movie::query()->where('active', true)->withAvg('reviews', 'rating')->withCount('reviews');
        if ($request->filled('genre'))
            $query->where('genre', $request->string('genre')->toString());
        $movies = $query->orderByDesc('release_date')->orderBy('title')->paginate(12)->withQueryString();
        $genres = Movie::where('active', true)->distinct()->orderBy('genre')->pluck('genre');
        return view('home', compact('movies', 'genres'));
    }
}
