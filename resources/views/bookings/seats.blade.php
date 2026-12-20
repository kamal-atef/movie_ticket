@extends('layouts.app') @section('title', __('messages.choose_seats')) @section('content')
    <h1>{{ $showtime->movie->title }} · {{ $showtime->starts_at->format('d/m H:i') }}</h1>
    <p>{{ $showtime->auditorium->branch->name }} / {{ $showtime->auditorium->name }}</p>
    <div class="panel">
        <div style="text-align:center;padding:12px;border-bottom:4px solid var(--accent);margin-bottom:18px">
            {{ __('messages.screen') }}</div>
        <form method="post" action="{{ route('bookings.store', $showtime) }}">@csrf<div class="seat-grid"><div class="grid">
                @foreach($seats->groupBy('row_label') as $row => $rowSeats)
                    <div class="flex"><b>{{ $row }}</b>@foreach($rowSeats as $seat)<label style="margin:0"><input
                        style="width:auto" type="checkbox" name="seat_ids[]" value="{{ $seat->id }}"
                    @disabled(in_array($seat->id, $held))> {{ $seat->seat_number }}</label>@endforeach</div>
                @endforeach
            </div></div><label>{{ __('messages.payment_method') }}</label><select name="payment_method">
                <option value="card">{{ __('messages.card_paymob') }}</option>
                <option value="cash_at_cinema">{{ __('messages.cash_at_cinema') }}</option>
            </select><label>{{ __('messages.phone') }}</label><input name="phone" value="{{ auth()->user()->phone }}">
            <p><button>{{ __('messages.continue_booking') }}</button></p>
        </form>
</div>@endsection
