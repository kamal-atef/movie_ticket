<?php

namespace App\Http\Controllers;

use App\Models\BookingCancellationRequest;
use App\Models\Booking;
use App\Services\BookingCancellationService;
use App\Support\RecordsAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class BookingCancellationController extends Controller
{
    use RecordsAudit;

    public function store(Request $request, Booking $booking, BookingCancellationService $service): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:8', 'max:2000']]);
        try {
            $item = $service->request($booking, (int) $request->user()->id, $data['reason']);
            $this->recordAudit($request->user(), 'booking.cancellation.requested', 'booking_cancellation_request', (int) $item->id);
            return back()->with('success', __('cancellations.request_sent'));
        } catch (RuntimeException $error) {
            return back()->withErrors(['cancellation' => $error->getMessage()]);
        }
    }

    public function index(): View
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'customer_service'], true), 403);
        $requests = BookingCancellationRequest::with(['booking.showtime.movie', 'customer', 'reviewer'])->latest()->paginate(25);
        return view('support.cancellations', compact('requests'));
    }

    public function approve(Request $request, BookingCancellationRequest $cancellation, BookingCancellationService $service): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['admin', 'customer_service'], true), 403);
        try {
            $status = $service->approve($cancellation, (int) $request->user()->id);
            $this->recordAudit($request->user(), 'booking.cancellation.' . $status, 'booking_cancellation_request', (int) $cancellation->id);
            return back()->with('success', __('cancellations.processed_' . $status));
        } catch (RuntimeException $error) {
            return back()->withErrors(['cancellation' => $error->getMessage()]);
        }
    }

    public function reject(Request $request, BookingCancellationRequest $cancellation, BookingCancellationService $service): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['admin', 'customer_service'], true), 403);
        $data = $request->validate(['support_note' => ['nullable', 'string', 'max:2000']]);
        try {
            $service->reject($cancellation, (int) $request->user()->id, $data['support_note'] ?? null);
            $this->recordAudit($request->user(), 'booking.cancellation.rejected', 'booking_cancellation_request', (int) $cancellation->id);
            return back()->with('success', __('cancellations.processed_rejected'));
        } catch (RuntimeException $error) {
            return back()->withErrors(['cancellation' => $error->getMessage()]);
        }
    }

    public function confirmRefund(Request $request, BookingCancellationRequest $cancellation, BookingCancellationService $service): RedirectResponse
    {
        abort_unless(in_array($request->user()->role, ['admin', 'customer_service'], true), 403);
        try {
            $service->confirmRefund($cancellation, (int) $request->user()->id);
            $this->recordAudit($request->user(), 'booking.cancellation.refunded', 'booking_cancellation_request', (int) $cancellation->id);
            return back()->with('success', __('cancellations.processed_refunded'));
        } catch (RuntimeException $error) {
            return back()->withErrors(['cancellation' => $error->getMessage()]);
        }
    }
}
