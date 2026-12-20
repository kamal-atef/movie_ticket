<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AuditLog, Auditorium, Booking, BookingSeat, Branch, BranchHour, Movie, MovieReaction, Payment, Review, ReviewLike, ReviewReply, Seat, Showtime, StaffShift, StaffWeeklySchedule, User, SupportTicket, SupportReply};
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TrashController extends Controller
{
    private function types(): array
    {
        return [
            'branches' => ['model' => Branch::class, 'title' => __('messages.branches')],
            'branch_hours' => ['model' => BranchHour::class, 'title' => __('messages.branch_hours')],
            'users' => ['model' => User::class, 'title' => __('messages.staff')],
            'auditoriums' => ['model' => Auditorium::class, 'title' => __('messages.auditoriums')],
            'seats' => ['model' => Seat::class, 'title' => __('messages.seats')],
            'movies' => ['model' => Movie::class, 'title' => __('messages.movies')],
            'showtimes' => ['model' => Showtime::class, 'title' => __('messages.showtimes')],
            'bookings' => ['model' => Booking::class, 'title' => __('messages.bookings')],
            'booking_seats' => ['model' => BookingSeat::class, 'title' => __('messages.booked_seats')],
            'payments' => ['model' => Payment::class, 'title' => __('messages.payments')],
            'staff_shifts' => ['model' => StaffShift::class, 'title' => __('messages.shifts')],
            'staff_weekly_schedules' => ['model' => StaffWeeklySchedule::class, 'title' => __('messages.schedules')],
            'audit_logs' => ['model' => AuditLog::class, 'title' => __('messages.audit_logs')],
            'reviews' => ['model' => Review::class, 'title' => __('messages.reviews')],
            'movie_reactions' => ['model' => MovieReaction::class, 'title' => __('messages.movie_reactions')],
            'review_likes' => ['model' => ReviewLike::class, 'title' => __('messages.review_likes')],
            'review_replies' => ['model' => ReviewReply::class, 'title' => __('messages.review_replies')],
            'support_tickets' => ['model' => SupportTicket::class, 'title' => __('messages.support_tickets')],
            'support_replies' => ['model' => SupportReply::class, 'title' => __('messages.support_replies')],
        ];
    }

    public function index(Request $request): View
    {
        $types = $this->types();
        $selected = $request->query('type', 'bookings');
        abort_unless(isset($types[$selected]), 404);
        $cards = [];
        foreach ($types as $key => $type) {
            $class = $type['model'];
            $cards[] = ['key' => $key, 'title' => $type['title'], 'count' => $class::onlyTrashed()->count()];
        }
        $class = $types[$selected]['model'];
        $items = $class::onlyTrashed()->orderByDesc('deleted_at')->paginate(25)->withQueryString();
        $items->getCollection()->transform(function ($item) use ($selected): object {
            $item->setAttribute('_trash_label', $this->label($selected, $item));
            return $item;
        });
        return view('admin.trash', compact('cards', 'items', 'selected', 'types'));
    }

    public function softDelete(string $type, int $id): RedirectResponse
    {
        $class = $this->modelFor($type);
        $record = $class::query()->findOrFail($id);
        if ($record instanceof User && $record->id === auth()->id()) {
            return back()->withErrors(['trash' => __('messages.cannot_delete_self')]);
        }
        if ($record instanceof User && $record->role === 'admin' && User::where('role', 'admin')->where('active', true)->count() <= 1) {
            return back()->withErrors(['trash' => __('messages.keep_one_admin')]);
        }
        DB::transaction(fn () => $record->delete());
        return back()->with('success', __('messages.moved_to_trash'));
    }

    public function restore(string $type, int $id): RedirectResponse
    {
        $class = $this->modelFor($type);
        $record = $class::onlyTrashed()->findOrFail($id);
        DB::transaction(fn () => $record->restore());
        return back()->with('success', __('messages.restored'));
    }

    public function forceDelete(string $type, int $id): RedirectResponse
    {
        $class = $this->modelFor($type);
        $record = $class::onlyTrashed()->findOrFail($id);
        try {
            DB::transaction(fn () => $record->forceDelete());
        } catch (\Throwable $error) {
            report($error);
            return back()->withErrors(['trash' => __('messages.permanent_delete_blocked')]);
        }
        return back()->with('success', __('messages.permanently_deleted'));
    }

    private function modelFor(string $type): string
    {
        $entry = $this->types()[$type] ?? null;
        abort_unless($entry, 404);
        return $entry['model'];
    }

    private function label(string $type, object $item): string
    {
        $value = match ($type) {
            'branches' => $item->name,
            'branch_hours' => $item->branch?->name . ' · ' . __('messages.days')[$item->weekday],
            'users' => $item->full_name . ' · ' . $item->email,
            'auditoriums' => $item->branch?->name . ' · ' . $item->name,
            'seats' => $item->row_label . $item->seat_number,
            'movies' => $item->title,
            'showtimes' => $item->movie?->title . ' · ' . $item->starts_at,
            'bookings' => $item->booking_ref,
            'booking_seats' => __('messages.booking_ref') . ' #' . $item->booking_id . ' · seat #' . $item->seat_id,
            'payments' => $item->provider . ' · ' . $item->amount . ' EGP',
            'staff_shifts' => __('messages.shift') . ' #' . $item->id,
            'staff_weekly_schedules' => __('messages.schedule') . ' #' . $item->id,
            'audit_logs' => $item->action . ' · ' . $item->entity_type . ' #' . $item->entity_id,
            'reviews' => $item->rating . ' ★ · ' . $item->comment,
            'movie_reactions' => $item->reaction . ' · movie #' . $item->movie_id . ' · user #' . $item->user_id,
            'review_likes' => __('messages.reviews') . ' #' . $item->review_id . ' · user #' . $item->user_id,
            'review_replies' => __('messages.reviews') . ' #' . $item->review_id . ' · ' . $item->body,
            'support_tickets' => $item->subject . ' · #' . $item->id,
            'support_replies' => __('messages.support_ticket') . ' #' . $item->ticket_id . ' · ' . $item->body,
            default => '#'.$item->getKey(),
        };
        return trim((string) $value);
    }
}
