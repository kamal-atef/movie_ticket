@extends('layouts.app') @section('title', __('messages.invoice')) @section('content')
    <section class="panel" style="max-width:760px;margin:auto">
        <div class="flex">
            <h1>{{ __('messages.invoice') }}</h1><span class="spacer"></span><a class="btn"
                href="{{ route(!empty($staffInvoice) ? 'cashier.invoice.pdf' : 'bookings.pdf', $booking->booking_ref) }}">{{ __('messages.save_pdf') }}</a><button
                onclick="print()" class="secondary">{{ __('messages.print') }}</button>
        </div>
        <p>{{ __('messages.booking_ref') }}: <b>{{ $booking->booking_ref }}</b></p>
        <p>{{ $booking->showtime->movie->title }} · {{ $booking->showtime->starts_at->format('d/m/Y H:i') }}</p>
        <p>{{ $booking->showtime->auditorium->branch->name }} / {{ $booking->showtime->auditorium->name }}</p>
        <table class="table">
            <tr>
                <th>{{ __('messages.seat') }}</th>
                <th>{{ __('messages.price') }}</th>
            </tr>@foreach($booking->seats as $s)
                <tr>
                    <td>{{ $s->seat->row_label }}{{ $s->seat->seat_number }}</td>
                    <td>{{ number_format($s->unit_price, 2) }} EGP</td>
            </tr>@endforeach
        </table>
        <h2>{{ number_format($booking->total_amount, 2) }} EGP</h2>
        <p>{{ __('messages.payment_status') }}: {{ $booking->payment_status }} · {{ __('messages.payment_method') }}:
            {{ $booking->payment_method }}</p>
</section>@endsection