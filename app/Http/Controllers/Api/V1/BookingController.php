<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Payment;
use App\Models\Seat;
use App\Models\SeatHold;
use App\Models\Showtime;
use App\Services\PaymobService;
use App\Support\RecordsAudit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Mpdf\Mpdf;
use RuntimeException;

class BookingController extends Controller
{
    use RecordsAudit;

    public function index(Request $request): JsonResponse
    {
        $bookings = Booking::with(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat', 'payments'])
            ->where('customer_id', $request->user()->id)->latest('created_at')->paginate(20);
        return response()->json($bookings);
    }

    public function show(Request $request, string $ref): JsonResponse
    {
        $booking = $this->ownedBooking($request, $ref);
        return response()->json(['data' => $this->bookingData($booking)]);
    }

    public function invoicePdf(Request $request, string $ref)
    {
        $booking = $this->ownedBooking($request, $ref);
        $html = view('bookings.pdf', compact('booking'))->render();
        $tmp = storage_path('app/mpdf');
        if (!is_dir($tmp)) mkdir($tmp, 0700, true);
        $pdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'default_font' => 'dejavusans', 'tempDir' => $tmp]);
        $pdf->autoScriptToLang = true;
        $pdf->autoLangToFont = true;
        $pdf->SetDirectionality(app()->getLocale() === 'ar' ? 'rtl' : 'ltr');
        $pdf->WriteHTML($html);
        return response($pdf->Output('', 'S'), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="MovieTicket-Invoice-' . $booking->booking_ref . '.pdf"']);
    }

    public function store(Request $request, Showtime $showtime, PaymobService $paymob): JsonResponse
    {
        abort_unless($request->user()->role === 'customer', 403);
        $data = $request->validate([
            'seat_ids' => ['required', 'array', 'min:1', 'max:12'],
            'seat_ids.*' => ['required', 'integer', 'distinct'],
            'payment_method' => ['required', Rule::in(['card', 'cash_at_cinema'])],
            'phone' => [Rule::requiredIf($request->input('payment_method') === 'card'), 'nullable', 'string', 'min:8', 'max:30'],
        ]);
        if ($data['payment_method'] === 'card' && ($error = $paymob->configurationError())) {
            return response()->json(['message' => $error, 'error' => ['code' => 'payment_not_configured']], 503);
        }

        try {
            $booking = DB::transaction(function () use ($request, $showtime, $data): Booking {
                $lockedShow = Showtime::query()->whereKey($showtime->id)->where('status', 'scheduled')->where('starts_at', '>', now())->lockForUpdate()->first();
                if (!$lockedShow) throw new RuntimeException('This showtime is no longer available.');
                $lockedShow->load('auditorium.branch');
                if (!$lockedShow->auditorium?->active || !$lockedShow->auditorium?->branch?->active) throw new RuntimeException('This showtime is not available.');

                $seatIds = array_map('intval', $data['seat_ids']);
                $seats = Seat::where('auditorium_id', $lockedShow->auditorium_id)->where('active', true)->whereIn('id', $seatIds)->lockForUpdate()->get();
                if ($seats->count() !== count($seatIds)) throw new RuntimeException('One or more selected seats are invalid.');
                $occupied = SeatHold::where('showtime_id', $lockedShow->id)->whereIn('seat_id', $seatIds)
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->lockForUpdate()->exists();
                if ($occupied) throw new RuntimeException('One or more selected seats are no longer available.');

                $amount = $seats->sum(fn ($seat) => round((float) $lockedShow->ticket_price * ($seat->seat_type === 'premium' ? 1.25 : 1), 2));
                $card = $data['payment_method'] === 'card';
                $booking = Booking::create([
                    'booking_ref' => Str::upper(Str::random(12)), 'customer_id' => $request->user()->id,
                    'showtime_id' => $lockedShow->id, 'status' => $card ? 'pending_payment' : 'confirmed',
                    'payment_method' => $data['payment_method'], 'payment_status' => $card ? 'unpaid' : 'cash_due',
                    'total_amount' => $amount, 'hold_expires_at' => $card ? now()->addMinutes(15) : null,
                ]);
                foreach ($seats as $seat) {
                    $unit = round((float) $lockedShow->ticket_price * ($seat->seat_type === 'premium' ? 1.25 : 1), 2);
                    BookingSeat::create(['booking_id' => $booking->id, 'showtime_id' => $lockedShow->id, 'seat_id' => $seat->id, 'unit_price' => $unit]);
                    SeatHold::create(['booking_id' => $booking->id, 'showtime_id' => $lockedShow->id, 'seat_id' => $seat->id, 'expires_at' => $card ? now()->addMinutes(15) : null]);
                }
                if (!$card) Payment::create(['booking_id' => $booking->id, 'provider' => 'cashier', 'amount' => $amount, 'currency' => 'EGP', 'status' => 'initiated']);
                if (!empty($data['phone'])) $request->user()->update(['phone' => $data['phone']]);
                $this->recordAudit($request->user(), 'booking.create', 'booking', (int) $booking->id, ['payment_method' => $data['payment_method'], 'seat_count' => $seats->count(), 'channel' => 'api']);
                return $booking;
            }, 3);

            $checkoutUrl = null;
            if ($booking->payment_method === 'card') {
                $checkoutUrl = $paymob->createCheckout($booking, ['full_name' => $request->user()->full_name, 'email' => $request->user()->email, 'phone' => $data['phone']]);
            }
            $booking->load(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat', 'payments']);
            return response()->json(['data' => $this->bookingData($booking) + ['checkout_url' => $checkoutUrl]], 201);
        } catch (\Illuminate\Database\QueryException $error) {
            report($error);
            return response()->json(['message' => 'One or more selected seats are no longer available.', 'error' => ['code' => 'seat_unavailable']], 409);
        } catch (\Throwable $error) {
            report($error);
            if (isset($booking) && $booking->payment_method === 'card') {
                DB::transaction(function () use ($booking): void {
                    Booking::whereKey($booking->id)->where('status', 'pending_payment')->update(['status' => 'cancelled', 'payment_status' => 'failed']);
                    SeatHold::where('booking_id', $booking->id)->delete();
                    Payment::where('booking_id', $booking->id)->where('provider', 'paymob')->where('status', 'initiated')->update(['status' => 'failed', 'updated_at' => now()]);
                });
            }
            return response()->json(['message' => $error->getMessage(), 'error' => ['code' => 'booking_failed']], 422);
        }
    }

    private function ownedBooking(Request $request, string $ref): Booking
    {
        return Booking::with(['showtime.movie', 'showtime.auditorium.branch', 'seats.seat', 'payments'])
            ->where('customer_id', $request->user()->id)->where('booking_ref', strtoupper($ref))->firstOrFail();
    }

    private function bookingData(Booking $booking): array
    {
        return [
            'id' => $booking->id, 'reference' => $booking->booking_ref, 'status' => $booking->status,
            'payment_status' => $booking->payment_status, 'payment_method' => $booking->payment_method,
            'total_amount' => $booking->total_amount, 'currency' => 'EGP', 'created_at' => $booking->created_at,
            'hold_expires_at' => $booking->hold_expires_at,
            'showtime' => ['id' => $booking->showtime?->id, 'movie' => $booking->showtime?->movie?->title,
                'branch' => $booking->showtime?->auditorium?->branch?->name, 'hall' => $booking->showtime?->auditorium?->name,
                'starts_at' => $booking->showtime?->starts_at],
            'seats' => $booking->seats->map(fn ($row) => ['id' => $row->seat_id, 'row' => $row->seat?->row_label, 'number' => $row->seat?->seat_number, 'price' => $row->unit_price]),
            'payments' => $booking->payments->map(fn ($payment) => ['provider' => $payment->provider, 'amount' => $payment->amount, 'currency' => $payment->currency, 'status' => $payment->status]),
        ];
    }
}
