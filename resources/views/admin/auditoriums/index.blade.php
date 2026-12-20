@extends('layouts.app') @section('content')
    <h1>{{ __('messages.auditoriums') }}</h1>
    <form class="panel grid" method="post" action="{{ route('admin.auditoriums.store') }}">
        @csrf<label>{{ __('messages.branch') }}<select name="branch_id">
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                @endforeach
            </select></label><label>{{ __('messages.name') }}<input name="name"
                required></label><label>{{ __('messages.screen_type') }}<select name="screen_type">
                <option>standard</option>
                <option>imax</option>
                <option>4dx</option>
                <option>vip</option>
            </select></label><label>{{ __('messages.rows') }}<input type="number" name="rows" min="1" max="26"
                value="8"></label><label>{{ __('messages.seats_per_row') }}<input type="number" name="seats_per_row"
                min="1" max="30" value="12"></label><button>{{ __('messages.add') }}</button></form>
    <div class="grid">
        @foreach ($auditoriums as $a)
            <article class="card">
                <h3>{{ $a->branch->name }} · {{ $a->name }}</h3>
                <p>{{ $a->screen_type }} · {{ $a->seats_count }} {{ __('messages.seats') }}</p>
                <form method="post" action="{{ route('admin.auditoriums.toggle', $a) }}">@csrf
                    @method('patch')<button>{{ $a->active ? __('messages.disable') : __('messages.enable') }}</button>
                </form>
                <form method="post" action="{{ route('admin.trash.delete', ['auditoriums', $a->id]) }}">@csrf
                    @method('delete')<button>{{ __('messages.move_to_trash') }}</button></form>
            </article>
        @endforeach
    </div>{{ $auditoriums->links() }}
@endsection
