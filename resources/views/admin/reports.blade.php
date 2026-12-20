@extends('layouts.app') @section('content')
    <h1>{{ __('messages.reports') }}</h1>
    <form class="flex"><select name="period">
            @foreach (['day', 'week', 'month', 'year'] as $p)
                <option value="{{ $p }}" @selected($period === $p)>{{ __('messages.' . $p) }}</option>
            @endforeach
        </select><select name="branch_id">
            <option value="">{{ __('messages.all_branches') }}</option>
            @foreach ($branches as $b)
                <option value="{{ $b->id }}" @selected(request('branch_id') == $b->id)>{{ $b->name }}</option>
            @endforeach
        </select><button>{{ __('messages.filter') }}</button></form>
    <div class="grid">
        <div class="card">{{ __('messages.revenue') }}
            <h2>{{ number_format($revenue, 2) }} EGP</h2>
        </div>
        <div class="card">{{ __('messages.card') }}
            <h2>{{ number_format($card, 2) }} EGP</h2>
        </div>
        <div class="card">{{ __('messages.cash') }}
            <h2>{{ number_format($cash, 2) }} EGP</h2>
        </div>
        <div class="card">{{ __('messages.payments') }}
            <h2>{{ $count }}</h2>
        </div>
    </div>
    <div class="panel">
        <table class="table">
            <tr>
                <th>{{ __('messages.booking_ref') }}</th>
                <th>{{ __('messages.movie') }}</th>
                <th>{{ __('messages.created') }}</th>
                <th>{{ __('messages.amount') }}</th>
                <th>{{ __('messages.status') }}</th>
            </tr>
            @foreach ($bookings as $b)
                <tr>
                    <td>{{ $b->booking_ref }}</td>
                    <td>{{ $b->showtime->movie->title }}</td>
                    <td>{{ $b->created_at }}</td>
                    <td>{{ number_format($b->total_amount, 2) }}</td>
                    <td>{{ $b->payment_status }}</td>
                </tr>
            @endforeach
        </table>{{ $bookings->links() }}
    </div>
    <div class="grid">
        <section class="panel">
            <h2>{{ __('messages.shift_report') }}</h2>
            <table class="table">
                <tr>
                    <th>{{ __('messages.employee') }}</th>
                    <th>{{ __('messages.branch') }}</th>
                    <th>{{ __('messages.starts_at') }}</th>
                    <th>{{ __('messages.cash_opening') }}</th>
                    <th>{{ __('messages.cash_closing') }}</th>
                    <th>{{ __('messages.status') }}</th>
                </tr>
                @foreach ($shifts as $shift)
                    <tr>
                        <td>{{ $shift->full_name }}</td>
                        <td>{{ $shift->branch_name }}</td>
                        <td>{{ $shift->starts_at }}</td>
                        <td>{{ number_format($shift->cash_opening, 2) }}</td>
                        <td>{{ $shift->cash_closing === null ? '—' : number_format($shift->cash_closing, 2) }}</td>
                        <td>{{ $shift->status }}</td>
                        <td>
                            <form method="post" action="{{ route('admin.trash.delete', ['staff_shifts', $shift->id]) }}">
                                @csrf @method('delete')<button>{{ __('messages.move_to_trash') }}</button></form>
                        </td>
                    </tr>
                @endforeach
            </table>
        </section>
        <section class="panel">
            <h2>{{ __('messages.checkins') }}</h2>
            <table class="table">
                <tr>
                    <th>{{ __('messages.employee') }}</th>
                    <th>{{ __('messages.booking_ref') }}</th>
                    <th>{{ __('messages.created') }}</th>
                </tr>
                @foreach ($checkins as $c)
                    <tr>
                        <td>{{ $c->full_name }}</td>
                        <td>{{ $c->booking_ref }}</td>
                        <td>{{ $c->created_at }}</td>
                    </tr>
                @endforeach
            </table>
        </section>
    </div>
@endsection
