<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingCancellationRequest;
use App\Services\BookingCancellationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class BookingCancellationController extends Controller
{
    public function store(Request $request, string $ref, BookingCancellationService $service): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:8', 'max:2000']]);
        $booking = Booking::where('booking_ref', strtoupper($ref))->where('customer_id', $request->user()->id)->firstOrFail();
        try {
            $item = $service->request($booking, (int) $request->user()->id, $data['reason']);
            return response()->json(['data' => ['id' => $item->id, 'status' => $item->status]], 201);
        } catch (RuntimeException $error) {
            return response()->json(['message' => $error->getMessage()], 422);
        }
    }

    public function index(): JsonResponse
    {
        $requests = BookingCancellationRequest::with(['booking.showtime.movie', 'customer'])->latest()->paginate(25);
        return response()->json($requests);
    }

    public function approve(Request $request, BookingCancellationRequest $cancellation, BookingCancellationService $service): JsonResponse
    {
        try {
            $status = $service->approve($cancellation, (int) $request->user()->id);
            return response()->json(['data' => ['id' => $cancellation->id, 'status' => $status]]);
        } catch (RuntimeException $error) {
            return response()->json(['message' => $error->getMessage()], 422);
        }
    }

    public function reject(Request $request, BookingCancellationRequest $cancellation, BookingCancellationService $service): JsonResponse
    {
        $data = $request->validate(['support_note' => ['nullable', 'string', 'max:2000']]);
        try {
            $service->reject($cancellation, (int) $request->user()->id, $data['support_note'] ?? null);
            return response()->json(['data' => ['id' => $cancellation->id, 'status' => 'rejected']]);
        } catch (RuntimeException $error) {
            return response()->json(['message' => $error->getMessage()], 422);
        }
    }

    public function confirmRefund(Request $request, BookingCancellationRequest $cancellation, BookingCancellationService $service): JsonResponse
    {
        try {
            $service->confirmRefund($cancellation, (int) $request->user()->id);
            return response()->json(['data' => ['id' => $cancellation->id, 'status' => 'refunded']]);
        } catch (RuntimeException $error) {
            return response()->json(['message' => $error->getMessage()], 422);
        }
    }
}
