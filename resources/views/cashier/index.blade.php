@extends('layouts.app') @section('content')
    <div class="panel">
        <h2>{{ __('messages.walk_in_sale') }}</h2>
        <form class="grid" method="post" action="{{ route('cashier.sale') }}">
            @csrf<label>{{ __('messages.showtime') }}<select name="showtime_id" required>
                    @foreach ($showtimes as $s)
                        <option value="{{ $s->id }}">{{ $s->movie->title }} · {{ $s->starts_at->format('d/m H:i') }} ·
                            {{ $s->auditorium->name }}</option>
                    @endforeach
                </select></label><label>{{ __('messages.seat') }}<select name="seat_id" required>
                    @foreach ($seats as $seat)
                        <option value="{{ $seat->id }}">{{ $seat->row_label }}{{ $seat->seat_number }} ·
                            {{ $seat->auditorium->name }}</option>
                    @endforeach
                </select></label><label>{{ __('messages.customer_name') }}<input name="guest_name"
                    required></label><label>{{ __('messages.phone') }}<input name="guest_phone"
                    required></label><button>{{ __('messages.create_cash_booking') }}</button></form>
    </div>
    <h1>{{ __('messages.cashier') }}</h1>
    <div class="panel">
        <h2>{{ __('messages.shift') }}</h2>
        @if ($shift)
            <p>{{ __('messages.shift_open') }} · {{ $shift->starts_at }}</p>
            <form method="post" action="{{ route('cashier.shift') }}">@csrf<input type="hidden" name="action"
                    value="close"><label>{{ __('messages.cash_closing') }}<input type="number" step="0.01"
                    name="amount" required></label><button>{{ __('messages.close_shift') }}</button></form>@else<form
                method="post" action="{{ route('cashier.shift') }}">@csrf<input type="hidden" name="action"
                    value="open"><label>{{ __('messages.cash_opening') }}<input type="number" step="0.01"
                        name="amount" value="0" required></label><button>{{ __('messages.open_shift') }}</button>
            </form>
        @endif
    </div>
    <div class="panel">
        <h2>{{ __('messages.cash_due') }}</h2>
        @foreach ($bookings as $b)
            <div class="flex"><span><a href="{{ route('cashier.invoice', $b->booking_ref) }}">{{ $b->booking_ref }} ·
                        {{ $b->showtime->movie->title }}</a> · {{ number_format($b->total_amount, 2) }}
                    EGP</span>
                @if ($b->payment_status === 'cash_due' && $shift)
                    <form method="post" action="{{ route('cashier.collect', $b) }}">
                        @csrf<button>{{ __('messages.collect_cash') }}</button></form>
                @endif
            </div>
        @endforeach{{ $bookings->links() }}
    </div>
@endsection
