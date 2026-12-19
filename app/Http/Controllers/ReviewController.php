<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Movie;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function storeMovie(Request $request, Movie $movie): RedirectResponse
    {
        return $this->save($request, $movie);
    }

    public function storeBranch(Request $request, Branch $branch): RedirectResponse
    {
        return $this->save($request, $branch);
    }

    private function save(Request $request, Movie|Branch $subject): RedirectResponse
    {
        abort_unless($request->user()?->role === 'customer', 403);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:3', 'max:3000'],
        ]);

        $review = Review::withTrashed()
            ->where('user_id', $request->user()->id)
            ->where('reviewable_type', $subject->getMorphClass())
            ->where('reviewable_id', $subject->getKey())
            ->first() ?? new Review();
        if ($review->trashed()) $review->restore();
        $review->fill($data + [
            'user_id' => $request->user()->id,
            'reviewable_type' => $subject->getMorphClass(),
            'reviewable_id' => $subject->getKey(),
        ])->save();

        return back()->with('success', __('messages.review_saved'));
    }
}
