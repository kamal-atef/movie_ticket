@extends('layouts.app')
@section('title', __('messages.choose_seats'))
@section('content')
    <header class="booking-heading">
        <p class="muted">{{ $showtime->auditorium->branch->name }} · {{ $showtime->auditorium->name }}</p>
        <h1>{{ $showtime->movie->title }} · {{ $showtime->starts_at->format('d/m H:i') }}</h1>
    </header>

    <section class="panel booking-panel">
        <form method="post" action="{{ route('bookings.store', $showtime) }}">
            @csrf
        <div class="cinema-layout">
            <div class="screen-stage" aria-label="{{ __('messages.screen') }}">
                <div class="screen-surface"></div>
                <span>{{ __('messages.screen') }}</span>
            </div>

            <div class="seat-legend" aria-label="{{ __('messages.seat_legend') }}">
                <span><i class="legend-seat available"></i>{{ __('messages.available') }}</span>
                <span><i class="legend-seat selected"></i>{{ __('messages.selected') }}</span>
                <span><i class="legend-seat unavailable"></i>{{ __('messages.unavailable') }}</span>
                <span><i class="legend-seat premium"></i>{{ __('messages.premium') }}</span>
            </div>

            <div class="seat-map-scroll" role="region" aria-label="{{ __('messages.seat_map') }}" tabindex="0">
                <div class="seat-map" dir="ltr">
                    @foreach ($seats->groupBy('row_label') as $row => $rowSeats)
                        <div class="seat-row" aria-label="{{ __('messages.row') }} {{ $row }}">
                            <span class="row-marker">{{ $row }}</span>
                            @foreach ($rowSeats as $seat)
                                @php($isHeld = in_array($seat->id, $held))
                                <label @class(['seat-option', 'is-premium' => $seat->seat_type === 'premium', 'is-unavailable' => $isHeld])
                                    title="{{ __('messages.row') }} {{ $row }} · {{ __('messages.seat') }} {{ $seat->seat_number }}{{ $seat->seat_type === 'premium' ? ' · ' . __('messages.premium') : '' }}">
                                    <input class="seat-checkbox" type="checkbox" name="seat_ids[]" value="{{ $seat->id }}"
                                        aria-label="{{ __('messages.row') }} {{ $row }} {{ __('messages.seat') }} {{ $seat->seat_number }}"
                                        @disabled($isHeld)>
                                    <span class="seat-shape" aria-hidden="true"></span>
                                    <span class="seat-number">{{ $seat->seat_number }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="booking-options">
            <label for="payment_method">{{ __('messages.payment_method') }}</label>
            <select id="payment_method" name="payment_method">
                <option value="card">{{ __('messages.card_paymob') }}</option>
                <option value="cash_at_cinema">{{ __('messages.cash_at_cinema') }}</option>
            </select>
            <label for="booking_phone">{{ __('messages.phone') }}</label>
            <input id="booking_phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ auth()->user()->phone }}">
            <button class="booking-submit">{{ __('messages.continue_booking') }}</button>
        </div>
        </form>
    </section>
@endsection
