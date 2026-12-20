@extends('layouts.app') @section('content')
    <h1>{{ __('messages.bookings') }}</h1>
    <div class="panel">
        <table class="table">
            <thead>
                <tr>
                    <th>{{ __('messages.booking_ref') }}</th>
                    <th>{{ __('messages.customer') }}</th>
                    <th>{{ __('messages.movie') }}</th>
                    <th>{{ __('messages.created') }}</th>
                    <th>{{ __('messages.amount') }}</th>
                    <th>{{ __('messages.status') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bookings as $b)
                    <tr>
                        <td>{{ $b->booking_ref }}</td>
                        <td>{{ $b->customer?->full_name ?? ($b->guest_name ?? '—') }}</td>
                        <td>{{ $b->showtime->movie->title }}</td>
                        <td>{{ $b->created_at }}</td>
                        <td>{{ number_format($b->total_amount, 2) }} EGP</td>
                        <td>{{ $b->status }}</td>
                        <td>
                            <form method="post" action="{{ route('admin.trash.delete', ['bookings', $b->id]) }}">@csrf
                                @method('delete')<button>{{ __('messages.move_to_trash') }}</button></form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>{{ $bookings->links() }}
    </div>
@endsection
