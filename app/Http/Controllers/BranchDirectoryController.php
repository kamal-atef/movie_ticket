<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\View\View;

class BranchDirectoryController extends Controller
{
    public function index(): View
    {
        $branches = Branch::where('active', true)
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->orderBy('name')
            ->paginate(12);

        return view('branches.index', compact('branches'));
    }

    public function show(Branch $branch): View
    {
        abort_unless($branch->active, 404);
        $branch->load(['hours' => fn ($q) => $q->orderBy('weekday'), 'reviews.user', 'reviews.likes', 'reviews.replies.user']);
        $averageRating = $branch->reviews()->avg('rating');

        return view('branches.show', compact('branch', 'averageRating'));
    }
}
