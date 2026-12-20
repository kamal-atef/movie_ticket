<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\{AuditLog, Booking, BookingSeat, Payment, Seat, SeatHold, Showtime, StaffShift};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffController extends Controller
{
    public function schedule(Request $request): JsonResponse
    {
        return response()->json(['data' => ['salary' => $request->user()->monthly_salary, 'weekly_schedule' => $request->user()->weeklySchedules()->orderBy('weekday')->get()]]);
    }

    public function cashier(Request $request): JsonResponse
    {
        $user = $request->user();
        return response()->json(['data' => [
            'open_shift' => StaffShift::where('user_id', $user->id)->where('status', 'open')->latest('starts_at')->first(),
            'cash_due_bookings' => Booking::with(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat'])->whereIn('payment_status', ['cash_due', 'paid'])->whereHas('showtime.auditorium', fn ($q) => $q->where('branch_id', $user->branch_id))->latest('created_at')->paginate(25),
            'upcoming_showtimes' => Showtime::with(['movie', 'auditorium'])->where('status', 'scheduled')->where('starts_at', '>', now())->whereHas('auditorium', fn ($q) => $q->where('branch_id', $user->branch_id))->orderBy('starts_at')->get(),
        ]]);
    }

    public function shift(Request $request): JsonResponse
    {
        $data = $request->validate(['action' => ['required', 'in:open,close'], 'amount' => ['required', 'numeric', 'min:0']]);
        $user = $request->user();
        return DB::transaction(function () use ($user, $data): JsonResponse {
            $shift = StaffShift::where('user_id', $user->id)->where('status', 'open')->lockForUpdate()->first();
            if ($data['action'] === 'open') {
                if ($shift) throw ValidationException::withMessages(['shift' => 'A shift is already open.']);
                $shift = StaffShift::create(['user_id' => $user->id, 'branch_id' => $user->branch_id, 'starts_at' => now(), 'cash_opening' => $data['amount'], 'status' => 'open']);
            } else {
                if (!$shift) throw ValidationException::withMessages(['shift' => 'There is no open shift.']);
                $shift->update(['ends_at' => now(), 'cash_closing' => $data['amount'], 'status' => 'closed']);
            }
            return response()->json(['data' => $shift->fresh()]);
        });
    }

    public function collect(Request $request, Booking $booking): JsonResponse
    {
        $user = $request->user();
        $shift = StaffShift::where('user_id', $user->id)->where('status', 'open')->firstOrFail();
        abort_unless($booking->payment_status === 'cash_due' && $booking->showtime()->whereHas('auditorium', fn ($q) => $q->where('branch_id', $user->branch_id))->exists(), 404);
        DB::transaction(function () use ($booking, $user, $shift): void {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_if($locked->payment_status !== 'cash_due', 409);
            $locked->update(['payment_status' => 'paid', 'paid_at' => now()]);
            Payment::where('booking_id', $locked->id)->where('provider', 'cashier')->update(['status' => 'cash_collected', 'collected_by' => $user->id, 'updated_at' => now(), 'payload' => ['shift_id' => $shift->id]]);
            AuditLog::create(['actor_id' => $user->id, 'action' => 'cashier.collect', 'entity_type' => 'booking', 'entity_id' => $locked->id, 'details' => ['shift_id' => $shift->id, 'channel' => 'api']]);
        });
        return response()->json(['data' => ['id' => $booking->id, 'payment_status' => 'paid']]);
    }

    public function walkIn(Request $request): JsonResponse
    {
        $data = $request->validate(['showtime_id' => ['required', 'integer', 'exists:showtimes,id'], 'seat_ids' => ['required', 'array', 'min:1', 'max:12'], 'seat_ids.*' => ['required', 'integer', 'distinct'], 'guest_name' => ['required', 'string', 'max:120'], 'guest_phone' => ['required', 'string', 'max:30']]);
        $user = $request->user();
        $shift = StaffShift::where('user_id', $user->id)->where('status', 'open')->firstOrFail();
        $booking = DB::transaction(function () use ($data, $user, $shift): Booking {
            $show = Showtime::with('auditorium')->whereKey($data['showtime_id'])->where('status', 'scheduled')->where('starts_at', '>', now())->lockForUpdate()->firstOrFail();
            abort_unless((int) $show->auditorium->branch_id === (int) $user->branch_id, 403);
            $ids = array_map('intval', $data['seat_ids']);
            $seats = Seat::where('auditorium_id', $show->auditorium_id)->where('active', true)->whereIn('id', $ids)->lockForUpdate()->get();
            if ($seats->count() !== count($ids)) throw ValidationException::withMessages(['seat_ids' => 'One or more seats are invalid.']);
            if (SeatHold::where('showtime_id', $show->id)->whereIn('seat_id', $ids)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->lockForUpdate()->exists()) abort(409, 'One or more seats are no longer available.');
            $total = $seats->sum(fn ($seat) => round((float) $show->ticket_price * ($seat->seat_type === 'premium' ? 1.25 : 1), 2));
            $booking = Booking::create(['booking_ref' => Str::upper(Str::random(12)), 'guest_name' => $data['guest_name'], 'guest_phone' => $data['guest_phone'], 'showtime_id' => $show->id, 'status' => 'confirmed', 'payment_method' => 'cash_at_cinema', 'payment_status' => 'cash_due', 'total_amount' => $total]);
            foreach ($seats as $seat) {
                $price = round((float) $show->ticket_price * ($seat->seat_type === 'premium' ? 1.25 : 1), 2);
                BookingSeat::create(['booking_id' => $booking->id, 'showtime_id' => $show->id, 'seat_id' => $seat->id, 'unit_price' => $price]);
                SeatHold::create(['booking_id' => $booking->id, 'showtime_id' => $show->id, 'seat_id' => $seat->id, 'expires_at' => null]);
            }
            Payment::create(['booking_id' => $booking->id, 'provider' => 'cashier', 'amount' => $total, 'currency' => 'EGP', 'status' => 'initiated', 'payload' => ['shift_id' => $shift->id]]);
            return $booking;
        }, 3);
        return response()->json(['data' => $booking->load(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat', 'payments'])], 201);
    }

    public function usher(Request $request): JsonResponse
    {
        $user = $request->user();
        $bookings = Booking::with(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat'])->where('status', 'confirmed')->whereHas('showtime', fn ($q) => $q->where('starts_at', '<=', now()->addMinutes(30))->where('ends_at', '>=', now())->whereHas('auditorium', fn ($a) => $a->where('branch_id', $user->branch_id)))->latest()->paginate(30);
        return response()->json($bookings);
    }

    public function checkin(Request $request, Booking $booking): JsonResponse
    {
        $user = $request->user();
        DB::transaction(function () use ($booking, $user): void {
            $locked = Booking::with('showtime.auditorium')->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $locked->showtime->auditorium->branch_id === (int) $user->branch_id && $locked->showtime->starts_at->lte(now()->addMinutes(30)) && $locked->showtime->ends_at->gte(now()) && $locked->status === 'confirmed' && $locked->payment_status === 'paid', 403);
            $locked->update(['status' => 'checked_in']);
            AuditLog::create(['actor_id' => $user->id, 'action' => 'usher.checkin', 'entity_type' => 'booking', 'entity_id' => $locked->id, 'details' => ['channel' => 'api']]);
        });
        return response()->json(['data' => ['id' => $booking->id, 'status' => 'checked_in']]);
    }
}
