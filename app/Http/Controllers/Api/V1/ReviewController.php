<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Movie;
use App\Models\MovieReaction;
use App\Models\Review;
use App\Models\ReviewLike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function movie(Request $request, Movie $movie): JsonResponse { return $this->save($request, $movie); }
    public function branch(Request $request, Branch $branch): JsonResponse { return $this->save($request, $branch); }

    public function react(Request $request, Movie $movie): JsonResponse
    {
        abort_unless($request->user()->role === 'customer', 403);
        $data = $request->validate(['reaction' => ['required', 'in:like,dislike']]);
        $row = MovieReaction::withTrashed()->firstOrNew(['movie_id' => $movie->id, 'user_id' => $request->user()->id]);
        if ($row->trashed()) $row->restore();
        $row->reaction = $data['reaction'];
        $row->save();
        return response()->json(['data' => ['reaction' => $row->reaction, 'likes' => $movie->reactions()->where('reaction', 'like')->count(), 'dislikes' => $movie->reactions()->where('reaction', 'dislike')->count()]]);
    }

    public function toggleLike(Request $request, Review $review): JsonResponse
    {
        abort_unless($request->user()->role === 'customer', 403);
        $row = ReviewLike::withTrashed()->firstOrNew(['review_id' => $review->id, 'user_id' => $request->user()->id]);
        if ($row->exists && !$row->trashed()) $row->delete();
        elseif ($row->trashed()) $row->restore();
        else $row->save();
        return response()->json(['data' => ['liked' => !$row->trashed(), 'likes' => $review->likes()->count()]]);
    }

    public function reply(Request $request, Review $review): JsonResponse
    {
        $this->authorizeModerator($request, $review);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:2000']]);
        $reply = $review->replies()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $reply->load('user:id,full_name');
        return response()->json(['data' => ['id' => $reply->id, 'body' => $reply->body, 'user' => $reply->user->full_name, 'created_at' => $reply->created_at]], 201);
    }

    public function delete(Request $request, Review $review): JsonResponse
    {
        $this->authorizeModerator($request, $review);
        $review->delete();
        return response()->json(['message' => 'Comment moved to trash.']);
    }

    private function save(Request $request, Movie|Branch $subject): JsonResponse
    {
        abort_unless($request->user()->role === 'customer', 403);
        abort_unless(!($subject instanceof Movie) || $subject->active, 404);
        abort_unless(!($subject instanceof Branch) || $subject->active, 404);
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5'], 'comment' => ['required', 'string', 'min:3', 'max:3000']]);
        $review = Review::withTrashed()->firstOrNew([
            'user_id' => $request->user()->id,
            'reviewable_type' => $subject->getMorphClass(), 'reviewable_id' => $subject->getKey(),
        ]);
        if ($review->trashed()) $review->restore();
        $review->fill($data)->save();
        $review->load('user:id,full_name');
        return response()->json(['data' => ['id' => $review->id, 'rating' => $review->rating, 'comment' => $review->comment, 'user' => $review->user->full_name, 'updated_at' => $review->updated_at]], 201);
    }

    private function authorizeModerator(Request $request, Review $review): void
    {
        abort_unless(in_array($request->user()->role, ['admin', 'manager', 'customer_service'], true), 403);
        if ($request->user()->role === 'manager' && $review->reviewable_type === (new Branch())->getMorphClass()) {
            abort_unless((int) $review->reviewable_id === (int) $request->user()->branch_id, 403);
        }
    }
}
