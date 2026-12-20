@extends('layouts.app') @section('content')
    <section class="panel">
        <h1>{{ __('messages.payment_processing') }}</h1>
        <p>{{ __('messages.booking_ref') }}: {{ $booking->booking_ref }}</p>
        <p>{{ $booking->payment_status }}</p><a class="btn"
            href="{{ route('bookings.invoice', $booking->booking_ref) }}">{{ __('messages.invoice') }}</a>
    </section>
@endsection
