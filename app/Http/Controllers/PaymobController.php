<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\SeatHold;
use App\Services\PaymobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymobController extends Controller
{
    public function callback(Request $request, PaymobService $paymob): JsonResponse
    {
        $body = $request->json()->all();
        $object = $body['obj'] ?? $body;
        $hmac = (string) ($body['hmac'] ?? $object['hmac'] ?? $request->query('hmac', ''));
        if (!$paymob->validHmac($object, $hmac))
            return response()->json(['ok' => false, 'error' => 'invalid_hmac'], 401);
        if (filter_var($object['pending'] ?? false, FILTER_VALIDATE_BOOLEAN))
            return response()->json(['ok' => true, 'pending' => true]);

        $reference = (string) ($object['order']['merchant_order_id'] ?? $object['merchant_order_id'] ?? $object['payment_key_claims']['extra']['booking_ref'] ?? '');
        $orderId = (string) ($object['order']['id'] ?? '');
        $result = DB::transaction(function () use ($object, $reference, $orderId) {
            if ($orderId === '' && $reference === '')
                return ['status' => 404, 'body' => ['ok' => false, 'error' => 'booking_not_found']];
            $paymentQuery = Payment::query()->where('provider', 'paymob')->where(function ($q) use ($orderId, $reference) {
                if ($orderId !== '')
                    $q->where('provider_reference', $orderId);
                if ($reference !== '') {
                    $method = $orderId !== '' ? 'orWhereHas' : 'whereHas';
                    $q->{$method}('booking', fn($booking) => $booking->where('booking_ref', $reference));
                }
            });
            $payment = $paymentQuery->lockForUpdate()->first();
            if (!$payment)
                return ['status' => 404, 'body' => ['ok' => false, 'error' => 'booking_not_found']];
            $booking = Booking::whereKey($payment->booking_id)->lockForUpdate()->firstOrFail();
            if ($booking->payment_status === 'paid')
                return ['status' => 200, 'body' => ['ok' => true, 'duplicate' => true]];

            $amount = (int) ($object['amount_cents'] ?? 0);
            $expected = (int) round((float) $booking->total_amount * 100);
            $providerPaid = filter_var($object['success'] ?? false, FILTER_VALIDATE_BOOLEAN)
                && !filter_var($object['error_occured'] ?? false, FILTER_VALIDATE_BOOLEAN)
                && !filter_var($object['is_voided'] ?? false, FILTER_VALIDATE_BOOLEAN)
                && strtoupper((string) ($object['currency'] ?? '')) === 'EGP'
                && $amount === $expected
                && abs((float) $payment->amount - (float) $booking->total_amount) < 0.001;
            $held = SeatHold::where('booking_id', $booking->id)->count();
            $ticketCount = $booking->seats()->count();
            $holdValid = $booking->status === 'pending_payment' && $held === $ticketCount && $booking->hold_expires_at && $booking->hold_expires_at->isFuture();
            $paid = $providerPaid && $holdValid;
            $payment->update(['status' => $paid ? 'paid' : 'failed', 'updated_at' => now(), 'payload' => ['transaction_id' => (string) ($object['id'] ?? ''), 'success' => $paid, 'provider_reported_success' => $providerPaid, 'amount_cents' => $amount, 'currency' => $object['currency'] ?? null, 'payment_method' => $object['source_data']['type'] ?? null]]);
            if ($paid) {
                $booking->update(['status' => 'confirmed', 'payment_status' => 'paid', 'paid_at' => now(), 'hold_expires_at' => null]);
                SeatHold::where('booking_id', $booking->id)->update(['expires_at' => null]);
            } else {
                if ($booking->status === 'pending_payment')
                    $booking->update(['status' => 'expired', 'payment_status' => 'failed']);
                SeatHold::where('booking_id', $booking->id)->delete();
            }
            AuditLog::create(['actor_id' => null, 'action' => 'paymob.callback', 'entity_type' => 'booking', 'entity_id' => $booking->id, 'details' => ['transaction_id' => (string) ($object['id'] ?? ''), 'payment_success' => $providerPaid, 'seats_held' => $holdValid]]);
            return ['status' => 200, 'body' => ['ok' => true]];
        }, 3);
        return response()->json($result['body'], $result['status']);
    }
}
