<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Payment;
use App\Models\Seat;
use App\Models\SeatHold;
use App\Models\Showtime;
use App\Services\PaymobService;
use App\Support\RecordsAudit;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Mpdf\Mpdf;
use RuntimeException;

class BookingController extends Controller
{
    use RecordsAudit;

    public function showtimes(Showtime $showtime): View
    {
        $showtime->load('movie', 'auditorium.branch');
        abort_unless($showtime->status === 'scheduled' && $showtime->starts_at->isFuture() && $showtime->auditorium->branch->active, 404);
        $seats = Seat::where('auditorium_id', $showtime->auditorium_id)->where('active', true)->orderBy('row_label')->orderBy('seat_number')->get();
        $expiredBookingIds = Booking::where('status', 'pending_payment')->whereNotNull('hold_expires_at')->where('hold_expires_at', '<=', now())->pluck('id');
        if ($expiredBookingIds->isNotEmpty()) {
            Booking::whereIn('id', $expiredBookingIds)->update(['status' => 'expired', 'payment_status' => 'failed']);
            SeatHold::whereIn('booking_id', $expiredBookingIds)->whereNotNull('expires_at')->delete();
        }
        SeatHold::where('showtime_id', $showtime->id)->whereNotNull('expires_at')->where('expires_at', '<=', now())->delete();
        $held = SeatHold::where('showtime_id', $showtime->id)->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->pluck('seat_id')->map(fn($id) => (int) $id)->all();
        return view('bookings.seats', compact('showtime', 'seats', 'held'));
    }

    public function store(Request $request, Showtime $showtime, PaymobService $paymob): RedirectResponse
    {
        $validated = $request->validate([
            'seat_ids' => ['required', 'array', 'min:1'],
            'seat_ids.*' => ['required', 'integer', 'distinct'],
            'payment_method' => ['required', Rule::in(['card', 'cash_at_cinema'])],
            'phone' => [Rule::requiredIf($request->input('payment_method') === 'card'), 'nullable', 'string', 'min:8', 'max:30'],
        ]);
        if ($validated['payment_method'] === 'card' && ($error = $paymob->configurationError())) {
            return back()->withErrors(['payment_method' => $error])->withInput();
        }
        $seatIds = array_map('intval', $validated['seat_ids']);
        $user = $request->user();

        try {
            $booking = DB::transaction(function () use ($showtime, $seatIds, $validated, $user) {
                $lockedShow = Showtime::query()->whereKey($showtime->id)->where('status', 'scheduled')->where('starts_at', '>', now())->lockForUpdate()->first();
                if (!$lockedShow)
                    throw new RuntimeException(__('This showtime is no longer available.'));

                $seats = Seat::query()->where('auditorium_id', $lockedShow->auditorium_id)->where('active', true)->whereIn('id', $seatIds)->lockForUpdate()->get();
                if ($seats->count() !== count($seatIds))
                    throw new RuntimeException(__('Selected seats are invalid.'));
                $occupied = SeatHold::query()->where('showtime_id', $lockedShow->id)->whereIn('seat_id', $seatIds)->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->lockForUpdate()->pluck('seat_id')->map(fn($id) => (int) $id)->all();
                if ($occupied)
                    throw new RuntimeException(__('The selected seats are no longer available.'));

                $amount = $seats->sum(fn($seat) => round((float) $lockedShow->ticket_price * ($seat->seat_type === 'premium' ? 1.25 : 1), 2));
                $ref = Str::upper(Str::random(12));
                $card = $validated['payment_method'] === 'card';
                $booking = Booking::create([
                    'booking_ref' => $ref,
                    'customer_id' => $user->id,
                    'showtime_id' => $lockedShow->id,
                    'status' => $card ? 'pending_payment' : 'confirmed',
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => $card ? 'unpaid' : 'cash_due',
                    'total_amount' => $amount,
                    'hold_expires_at' => $card ? now()->addMinutes(15) : null,
                ]);
                foreach ($seats as $seat) {
                    $unit = round((float) $lockedShow->ticket_price * ($seat->seat_type === 'premium' ? 1.25 : 1), 2);
                    BookingSeat::create(['booking_id' => $booking->id, 'showtime_id' => $lockedShow->id, 'seat_id' => $seat->id, 'unit_price' => $unit]);
                    SeatHold::create(['booking_id' => $booking->id, 'showtime_id' => $lockedShow->id, 'seat_id' => $seat->id, 'expires_at' => $card ? now()->addMinutes(15) : null]);
                }
                if (!$card)
                    Payment::create(['booking_id' => $booking->id, 'provider' => 'cashier', 'amount' => $amount, 'currency' => 'EGP', 'status' => 'initiated']);
                $user->phone = $validated['phone'] ?? $user->phone;
                $user->save();
                $this->recordAudit($user, 'booking.create', 'booking', (int) $booking->id, ['payment_method' => $validated['payment_method'], 'seat_count' => $seats->count()]);
                return $booking;
            }, 3);

            if ($booking->payment_method === 'cash_at_cinema')
                return redirect()->route('bookings.invoice', $booking->booking_ref);
            $url = $paymob->createCheckout($booking, ['full_name' => $user->full_name, 'email' => $user->email, 'phone' => $validated['phone']]);
            return redirect()->away($url);
        } catch (QueryException $error) {
            report($error);
            return back()->withErrors(['seat_ids' => __('The selected seats are no longer available.')])->withInput();
        } catch (\Throwable $error) {
            if (isset($booking) && $booking->payment_method === 'card') {
                DB::transaction(function () use ($booking) {
                    Booking::whereKey($booking->id)->where('status', 'pending_payment')->update(['status' => 'cancelled', 'payment_status' => 'failed']);
                    SeatHold::where('booking_id', $booking->id)->delete();
                    Payment::where('booking_id', $booking->id)->where('provider', 'paymob')->where('status', 'initiated')->update(['status' => 'failed']);
                });
            }
            return back()->withErrors(['payment_method' => $error->getMessage()])->withInput();
        }
    }

    public function index(Request $request): View
    {
        $bookings = Booking::with(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat', 'cancellationRequests'])->where('customer_id', $request->user()->id)->latest('created_at')->paginate(10);
        return view('bookings.index', compact('bookings'));
    }

    public function invoice(Request $request, string $ref): View
    {
        $booking = $this->customerBooking($request, $ref);
        return view('bookings.invoice', compact('booking'));
    }

    public function pdf(Request $request, string $ref)
    {
        $booking = $this->customerBooking($request, $ref);
        $html = view('bookings.pdf', compact('booking'))->render();
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'movieticket-mpdf';
        if (!is_dir($tmp))
            mkdir($tmp, 0700, true);
        $pdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'default_font' => 'dejavusans', 'tempDir' => $tmp, 'margin_top' => 15, 'margin_bottom' => 15]);
        $pdf->autoScriptToLang = true;
        $pdf->autoLangToFont = true;
        $pdf->SetDirectionality(app()->getLocale() === 'ar' ? 'rtl' : 'ltr');
        $pdf->SetTitle('MovieTicket Invoice ' . $booking->booking_ref);
        $pdf->WriteHTML($html);
        return response($pdf->Output('', 'S'), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="MovieTicket-Invoice-' . $booking->booking_ref . '.pdf"']);
    }

    public function paymentReturn(string $ref): View
    {
        $booking = Booking::where('booking_ref', $ref)->where('customer_id', auth()->id())->firstOrFail();
        return view('bookings.payment-return', compact('booking'));
    }

    private function customerBooking(Request $request, string $ref): Booking
    {
        return Booking::with(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat', 'payments'])
            ->where('booking_ref', strtoupper($ref))->where('customer_id', $request->user()->id)->firstOrFail();
    }
}
