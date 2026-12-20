<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\{ApiToken, AuditLog, Auditorium, Booking, BookingSeat, Branch, BranchHour, Movie, MovieReaction, Payment, Review, ReviewLike, ReviewReply, Seat, Showtime, StaffShift, StaffWeeklySchedule, SupportReply, SupportTicket, User};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrashController extends Controller
{
    private function types(): array
    {
        return [
            'branches' => Branch::class, 'branch_hours' => BranchHour::class, 'users' => User::class,
            'auditoriums' => Auditorium::class, 'seats' => Seat::class, 'movies' => Movie::class,
            'showtimes' => Showtime::class, 'bookings' => Booking::class, 'booking_seats' => BookingSeat::class,
            'payments' => Payment::class, 'staff_shifts' => StaffShift::class, 'staff_weekly_schedules' => StaffWeeklySchedule::class,
            'audit_logs' => AuditLog::class, 'reviews' => Review::class, 'movie_reactions' => MovieReaction::class,
            'review_likes' => ReviewLike::class, 'review_replies' => ReviewReply::class,
            'support_tickets' => SupportTicket::class, 'support_replies' => SupportReply::class,
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $types = $this->types();
        $selected = $request->query('type');
        if ($selected && !isset($types[$selected])) return response()->json(['message' => 'Unknown trash category.'], 404);
        if (!$selected) {
            $counts = [];
            foreach ($types as $name => $model) $counts[$name] = $model::onlyTrashed()->count();
            return response()->json(['data' => $counts]);
        }
        $model = $types[$selected];
        return response()->json($model::onlyTrashed()->orderByDesc('deleted_at')->paginate(30));
    }

    public function delete(string $type, int $id): JsonResponse
    {
        $model = $this->types()[$type] ?? null;
        abort_unless($model, 404);
        $record = $model::query()->findOrFail($id);
        if ($record instanceof User && (int) $record->id === (int) auth()->id()) return response()->json(['message' => 'You cannot move your own account to trash.'], 422);
        if ($record instanceof User && $record->role === 'admin' && User::where('role', 'admin')->where('active', true)->count() <= 1) return response()->json(['message' => 'At least one active administrator must remain.'], 422);
        $record->delete();
        return response()->json(['message' => 'Record moved to trash.']);
    }

    public function restore(string $type, int $id): JsonResponse
    {
        $model = $this->types()[$type] ?? null;
        abort_unless($model, 404);
        $record = $model::onlyTrashed()->findOrFail($id);
        $record->restore();
        return response()->json(['message' => 'Record restored.', 'data' => $record->fresh()]);
    }

    public function forceDelete(string $type, int $id): JsonResponse
    {
        $model = $this->types()[$type] ?? null;
        abort_unless($model, 404);
        $record = $model::onlyTrashed()->findOrFail($id);
        try { $record->forceDelete(); }
        catch (\Throwable $error) { report($error); return response()->json(['message' => 'The record is still referenced by other data.'], 409); }
        return response()->json(['message' => 'Record permanently deleted.']);
    }
}
