@extends('layouts.app') @section('content')
    <h1>
        {{ __('messages.showtimes') }}</h1>
    <form class="panel grid" method="post" action="{{ route('admin.showtimes.store') }}">
        @csrf<label>{{ __('messages.movie') }}<select name="movie_id">
                @foreach ($movies as $m)
                    <option value="{{ $m->id }}">{{ $m->title }}</option>
                @endforeach
            </select></label><label>{{ __('messages.auditorium') }}<select name="auditorium_id">
                @foreach ($auditoriums as $a)
                    <option value="{{ $a->id }}">{{ $a->branch->name }} · {{ $a->name }}</option>
                @endforeach
            </select></label><label>{{ __('messages.starts_at') }}<input type="datetime-local" name="starts_at"
                required></label><label>{{ __('messages.ticket_price') }}<input type="number" name="ticket_price"
                step="0.01" required></label><button>{{ __('messages.add') }}</button></form>
    <div class="panel">
        <table class="table">
            <tr>
                <th>{{ __('messages.movie') }}</th>
                <th>{{ __('messages.branch') }}</th>
                <th>{{ __('messages.starts_at') }}</th>
                <th></th>
            </tr>
            @foreach ($showtimes as $s)
                <tr>
                    <td>{{ $s->movie->title }}</td>
                    <td>{{ $s->auditorium->branch->name }}</td>
                    <td>{{ $s->starts_at->format('d/m/Y H:i') }}</td>
                    <td>
                        @if ($s->status === 'scheduled')
                            <form method="post" action="{{ route('admin.showtimes.cancel', $s) }}">@csrf
                                @method('patch')<button>{{ __('messages.cancel') }}</button></form>
                        @endif
                        <form method="post" action="{{ route('admin.trash.delete', ['showtimes', $s->id]) }}">@csrf
                            @method('delete')<button>{{ __('messages.move_to_trash') }}</button></form>
                    </td>
                </tr>
            @endforeach
        </table>{{ $showtimes->links() }}
    </div>
@endsection
