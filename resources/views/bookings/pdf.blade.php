<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<meta charset="utf-8">
<style>
    body {
        font-family: dejavusans;
        color: #222
    }

    table {
        border-collapse: collapse;
        width: 100%
    }

    td,
    th {
        border: 1px solid #aaa;
        padding: 8px
    }

    h1 {
        color: #c21f43
    }
</style>
<h1>CineStar · {{ __('messages.invoice') }}</h1>
<p>{{ __('messages.booking_ref') }}: {{ $booking->booking_ref }}</p>
<p>{{ $booking->showtime->movie->title }} · {{ $booking->showtime->starts_at->format('d/m/Y H:i') }}</p>
<table>
    <tr>
        <th>{{ __('messages.seat') }}</th>
        <th>{{ __('messages.price') }}</th>
    </tr>
    @foreach ($booking->seats as $s)
        <tr>
            <td>{{ $s->seat->row_label }}{{ $s->seat->seat_number }}</td>
            <td>{{ number_format($s->unit_price, 2) }} EGP</td>
        </tr>
    @endforeach
</table>
<h2>{{ number_format($booking->total_amount, 2) }} EGP</h2>
<p>{{ $booking->payment_status }}</p>

</html>
