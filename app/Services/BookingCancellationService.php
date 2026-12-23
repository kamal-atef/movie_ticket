<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingCancellationRequest;
use App\Models\Payment;
use App\Models\SeatHold;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BookingCancellationService
{
    public function request(Booking $booking, int $customerId, string $reason): BookingCancellationRequest
    {
        return DB::transaction(function () use ($booking, $customerId, $reason): BookingCancellationRequest {
            $booking = Booking::with('showtime')->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($booking->customer_id !== $customerId || $booking->status !== 'confirmed' || !$booking->showtime?->starts_at?->isFuture()) {
                throw new RuntimeException(__('cancellations.not_eligible'));
            }
            if (BookingCancellationRequest::where('booking_id', $booking->id)->whereIn('status', ['pending_review', 'approved', 'refund_pending', 'refund_failed'])->exists()) {
                throw new RuntimeException(__('cancellations.already_requested'));
            }
            return BookingCancellationRequest::create([
                'booking_id' => $booking->id, 'customer_id' => $customerId,
                'reason' => $reason, 'status' => 'pending_review',
            ]);
        }, 3);
    }

    /** Approves cash cancellations directly and asks Paymob to refund card payments. */
    public function approve(BookingCancellationRequest $request, int $agentId): string
    {
        $request = DB::transaction(function () use ($request, $agentId): BookingCancellationRequest {
            $locked = BookingCancellationRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if (!in_array($locked->status, ['pending_review', 'refund_failed'], true)) {
                throw new RuntimeException(__('cancellations.already_processed'));
            }
            $booking = Booking::with('showtime')->whereKey($locked->booking_id)->lockForUpdate()->firstOrFail();
            if ($booking->status !== 'confirmed' || !$booking->showtime?->starts_at?->isFuture()) {
                throw new RuntimeException(__('cancellations.not_eligible'));
            }
            $locked->reviewed_by = $agentId;
            $locked->reviewed_at = now();
            if ($booking->payment_method === 'card' && $booking->payment_status === 'paid') {
                $locked->status = 'refund_pending';
                $locked->save();
                return $locked->load('booking.payments');
            }
            if ($booking->payment_method !== 'cash_at_cinema' || $booking->payment_status !== 'cash_due') {
                throw new RuntimeException(__('cancellations.payment_not_refundable'));
            }
            $booking->update(['status' => 'cancelled', 'payment_status' => 'failed']);
            SeatHold::where('booking_id', $booking->id)->delete();
            $locked->status = 'approved';
            $locked->save();
            return $locked->load('booking.payments');
        }, 3);

        if ($request->status !== 'refund_pending') return $request->status;
        $booking = $request->booking;
        $payment = $booking->payments()->where('provider', 'paymob')->where('status', 'paid')->latest('id')->first();
        $transactionId = (string) data_get($payment?->payload, 'transaction_id', '');
        if (!$payment || $transactionId === '') {
            $request->update(['status' => 'refund_failed', 'support_note' => __('cancellations.missing_transaction')]);
            throw new RuntimeException(__('cancellations.missing_transaction'));
        }
        try {
            $response = Http::withHeaders(['Authorization' => 'Token ' . config('services.paymob.secret_key')])
                ->acceptJson()->timeout(25)->post('https://accept.paymob.com/api/acceptance/void_refund/refund', [
                    'transaction_id' => $transactionId,
                    'amount_cents' => (string) (int) round((float) $booking->total_amount * 100),
                ]);
            $result = $response->json();
            if (!$response->successful() || !is_array($result) || !filter_var($result['success'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $request->update(['status' => 'refund_failed', 'support_note' => mb_substr((string) ($result['message'] ?? 'Paymob refund request failed.'), 0, 2000)]);
                throw new RuntimeException(__('cancellations.refund_failed'));
            }
            if (filter_var($result['pending'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $request->update(['support_note' => __('cancellations.refund_processing')]);
                return 'refund_pending';
            }
            DB::transaction(function () use ($request, $booking, $payment, $result): void {
                $locked = BookingCancellationRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
                $locked->update(['status' => 'refunded', 'support_note' => null]);
                $payment->update(['status' => 'refunded', 'updated_at' => now(), 'payload' => array_merge($payment->payload ?? [], ['refund_transaction_id' => (string) ($result['id'] ?? ''), 'refunded_at' => now()->toIso8601String()])]);
                $booking->update(['status' => 'cancelled', 'payment_status' => 'refunded']);
                SeatHold::where('booking_id', $booking->id)->delete();
            }, 3);
            return 'refunded';
        } catch (RuntimeException $error) {
            throw $error;
        } catch (\Throwable $error) {
            report($error);
            $request->update(['status' => 'refund_failed', 'support_note' => __('cancellations.refund_failed')]);
            throw new RuntimeException(__('cancellations.refund_failed'));
        }
    }

    public function reject(BookingCancellationRequest $request, int $agentId, ?string $note): void
    {
        DB::transaction(function () use ($request, $agentId, $note): void {
            $locked = BookingCancellationRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending_review') throw new RuntimeException(__('cancellations.already_processed'));
            $locked->update(['status' => 'rejected', 'reviewed_by' => $agentId, 'reviewed_at' => now(), 'support_note' => $note]);
        }, 3);
    }

    /** Support may close an asynchronous Paymob refund after verifying it in the merchant dashboard. */
    public function confirmRefund(BookingCancellationRequest $request, int $agentId): void
    {
        DB::transaction(function () use ($request, $agentId): void {
            $locked = BookingCancellationRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'refund_pending') throw new RuntimeException(__('cancellations.already_processed'));
            $booking = Booking::whereKey($locked->booking_id)->lockForUpdate()->firstOrFail();
            $payment = Payment::where('booking_id', $booking->id)->where('provider', 'paymob')->where('status', 'paid')->latest('id')->first();
            if (!$payment) throw new RuntimeException(__('cancellations.missing_transaction'));
            $payment->update(['status' => 'refunded', 'updated_at' => now(), 'payload' => array_merge($payment->payload ?? [], ['refund_confirmed_by_support' => $agentId, 'refunded_at' => now()->toIso8601String()])]);
            $booking->update(['status' => 'cancelled', 'payment_status' => 'refunded']);
            SeatHold::where('booking_id', $booking->id)->delete();
            $locked->update(['status' => 'refunded', 'reviewed_by' => $agentId, 'reviewed_at' => now(), 'support_note' => null]);
        }, 3);
    }
}
