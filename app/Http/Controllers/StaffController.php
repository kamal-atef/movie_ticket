<?php
namespace App\Http\Controllers;
use App\Models\{AuditLog, Booking, Payment, SeatHold, Showtime, StaffShift, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mpdf\Mpdf;

class StaffController extends Controller
{
    public function schedule(Request $r)
    {
        $u = $r->user();
        return view('staff.my-schedule', ['user' => $u->load('weeklySchedules')]);
    }
    public function cashier(Request $r)
    {
        $u = $r->user();
        $shift = StaffShift::where('user_id', $u->id)->where('status', 'open')->latest('starts_at')->first();
        $bookings = Booking::with(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat'])->whereHas('showtime.auditorium', fn($q) => $q->where('branch_id', $u->branch_id))->whereIn('payment_status', ['cash_due', 'paid'])->latest('created_at')->paginate(25);
        $showtimes = Showtime::with(['movie', 'auditorium'])->where('status', 'scheduled')->where('starts_at', '>', now())->whereHas('auditorium', fn($q) => $q->where('branch_id', $u->branch_id))->orderBy('starts_at')->get();
        $seats = \App\Models\Seat::whereHas('auditorium', fn($q) => $q->where('branch_id', $u->branch_id))->where('active', 1)->orderBy('row_label')->orderBy('seat_number')->get();
        return view('cashier.index', compact('shift', 'bookings', 'showtimes', 'seats'));
    }
    public function shift(Request $r)
    {
        $d = $r->validate(['action' => 'required|in:open,close', 'amount' => 'required|numeric|min:0']);
        $u = $r->user();
        return DB::transaction(function () use ($r, $d, $u) {
            User::whereKey($u->id)->lockForUpdate()->first();
            $s = StaffShift::where('user_id', $u->id)->where('status', 'open')->lockForUpdate()->first();
            if ($d['action'] === 'open') {
                if ($s)
                    return back()->withErrors(['shift' => __('messages.shift_open')]);
                StaffShift::create(['user_id' => $u->id, 'branch_id' => $u->branch_id, 'starts_at' => now(), 'cash_opening' => $d['amount'], 'status' => 'open']);
            } else {
                if (!$s)
                    return back()->withErrors(['shift' => __('messages.shift_closed')]);
                $s->update(['ends_at' => now(), 'cash_closing' => $d['amount'], 'status' => 'closed']);
            }return back()->with('success', __('messages.saved'));
        });
    }
    public function collect(Request $r, Booking $booking)
    {
        $u = $r->user();
        $shift = StaffShift::where('user_id', $u->id)->where('status', 'open')->firstOrFail();
        abort_unless($booking->payment_status === 'cash_due' && $booking->showtime()->whereHas('auditorium', fn($q) => $q->where('branch_id', $u->branch_id))->exists(), 404);
        DB::transaction(function () use ($booking, $u, $shift) {
            $b = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($b->payment_status !== 'cash_due')
                abort(409);
            $b->update(['payment_status' => 'paid', 'paid_at' => now()]);
            Payment::where('booking_id', $b->id)->where('provider', 'cashier')->update(['status' => 'cash_collected', 'collected_by' => $u->id, 'updated_at' => now(), 'payload' => ['shift_id' => $shift->id]]);
            AuditLog::create(['actor_id' => $u->id, 'action' => 'cashier.collect', 'entity_type' => 'booking', 'entity_id' => $b->id, 'details' => ['shift_id' => $shift->id]]);
        });
        return back()->with('success', __('messages.saved'));
    }
    public function sale(Request $r)
    {
        $u = $r->user();
        $d = $r->validate(['showtime_id' => 'required|exists:showtimes,id', 'seat_id' => 'required|exists:seats,id', 'guest_name' => 'required|string|max:120', 'guest_phone' => 'required|string|max:30']);
        $shift = StaffShift::where('user_id', $u->id)->where('status', 'open')->firstOrFail();
        $booking = DB::transaction(function () use ($d, $u) {
            $show = Showtime::with('auditorium')->whereKey($d['showtime_id'])->where('status', 'scheduled')->where('starts_at', '>', now())->lockForUpdate()->firstOrFail();
            abort_unless($show->auditorium->branch_id === $u->branch_id, 403);
            $seat = \App\Models\Seat::where('auditorium_id', $show->auditorium_id)->where('active', 1)->whereKey($d['seat_id'])->lockForUpdate()->firstOrFail();
            if (SeatHold::where('showtime_id', $show->id)->where('seat_id', $seat->id)->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->exists())
                abort(409);
            $total = $show->ticket_price * ($seat->seat_type === 'premium' ? 1.25 : 1);
            $b = Booking::create(['booking_ref' => Str::upper(Str::random(12)), 'guest_name' => $d['guest_name'], 'guest_phone' => $d['guest_phone'], 'showtime_id' => $show->id, 'status' => 'confirmed', 'payment_method' => 'cash_at_cinema', 'payment_status' => 'cash_due', 'total_amount' => $total]);
            \App\Models\BookingSeat::create(['booking_id' => $b->id, 'showtime_id' => $show->id, 'seat_id' => $seat->id, 'unit_price' => $total]);
            SeatHold::create(['booking_id' => $b->id, 'showtime_id' => $show->id, 'seat_id' => $seat->id, 'expires_at' => null]);
            Payment::create(['booking_id' => $b->id, 'provider' => 'cashier', 'amount' => $total, 'currency' => 'EGP', 'status' => 'initiated']);
            return $b;
        });
        return redirect()->route('cashier.invoice', $booking->booking_ref)->with('success', __('messages.saved'));
    }
    public function invoice(Request $r, string $ref)
    {
        $u = $r->user();
        $booking = Booking::with(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat', 'payments'])->where('booking_ref', strtoupper($ref))->whereHas('showtime.auditorium', fn($q) => $q->where('branch_id', $u->branch_id))->firstOrFail();
        return view('bookings.invoice', compact('booking') + ['staffInvoice' => true]);
    }
    public function invoicePdf(Request $r, string $ref)
    {
        $u = $r->user();
        $booking = Booking::with(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat'])->where('booking_ref', strtoupper($ref))->whereHas('showtime.auditorium', fn($q) => $q->where('branch_id', $u->branch_id))->firstOrFail();
        $html = view('bookings.pdf', compact('booking'))->render();
        $tmp = storage_path('app/mpdf');
        if (!is_dir($tmp))
            mkdir($tmp, 0700, true);
        $pdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'default_font' => 'dejavusans', 'tempDir' => $tmp]);
        $pdf->autoScriptToLang = true;
        $pdf->autoLangToFont = true;
        $pdf->SetDirectionality(app()->getLocale() === 'ar' ? 'rtl' : 'ltr');
        $pdf->WriteHTML($html);
        return response($pdf->Output('', 'S'), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="MovieTicket-Invoice-' . $booking->booking_ref . '.pdf"']);
    }
    public function usher(Request $r)
    {
        $u = $r->user();
        $bookings = Booking::with(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat'])->where('status', 'confirmed')->whereHas('showtime', fn($q) => $q->where('starts_at', '<=', now()->addMinutes(30))->where('ends_at', '>=', now())->whereHas('auditorium', fn($a) => $a->where('branch_id', $u->branch_id)))->latest()->paginate(30);
        return view('usher.index', compact('bookings'));
    }
    public function checkin(Request $r, Booking $booking)
    {
        $u = $r->user();
        DB::transaction(function () use ($booking, $u) {
            $b = Booking::with('showtime.auditorium')->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($b->showtime->auditorium->branch_id === $u->branch_id && $b->showtime->starts_at->lte(now()->addMinutes(30)) && $b->showtime->ends_at->gte(now()) && $b->status === 'confirmed' && $b->payment_status === 'paid', 403);
            $b->update(['status' => 'checked_in']);
            AuditLog::create(['actor_id' => $u->id, 'action' => 'usher.checkin', 'entity_type' => 'booking', 'entity_id' => $b->id, 'details' => []]);
        });
        return back()->with('success', __('messages.saved'));
    }
}
