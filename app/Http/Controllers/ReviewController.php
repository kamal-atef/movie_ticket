<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Movie;
use App\Models\Review;
use App\Models\MovieReaction;
use App\Models\ReviewLike;
use App\Models\ReviewReply;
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

    public function reactToMovie(Request $request, Movie $movie): RedirectResponse
    {
        abort_unless($request->user()?->role === 'customer', 403);
        $data = $request->validate(['reaction' => ['required', 'in:like,dislike']]);
        $reaction = MovieReaction::withTrashed()->firstOrNew(['movie_id' => $movie->id, 'user_id' => $request->user()->id]);
        if ($reaction->trashed()) $reaction->restore();
        $reaction->reaction = $data['reaction'];
        $reaction->save();
        return back()->with('success', __('messages.movie_reaction_saved'));
    }

    public function toggleLike(Request $request, Review $review): RedirectResponse
    {
        abort_unless($request->user()?->role === 'customer', 403);
        $like = ReviewLike::withTrashed()->firstOrNew(['review_id' => $review->id, 'user_id' => $request->user()->id]);
        if ($like->exists && !$like->trashed()) $like->delete();
        else { if ($like->trashed()) $like->restore(); else $like->save(); }
        return back();
    }

    public function reply(Request $request, Review $review): RedirectResponse
    {
        $this->authorizeModerator($request, $review);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:2000']]);
        $review->replies()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        return back()->with('success', __('messages.comment_reply_saved'));
    }

    public function delete(Request $request, Review $review): RedirectResponse
    {
        $this->authorizeModerator($request, $review);
        $review->delete();
        return back()->with('success', __('messages.comment_deleted'));
    }

    private function authorizeModerator(Request $request, Review $review): void
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'manager', 'customer_service'], true), 403);
        if ($request->user()->role === 'manager' && $review->reviewable_type === (new Branch())->getMorphClass()) {
            abort_unless((int) $review->reviewable_id === (int) $request->user()->branch_id, 403);
        }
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
