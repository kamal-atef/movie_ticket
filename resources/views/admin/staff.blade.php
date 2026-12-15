@extends('layouts.app') @section('content')
    <h1>{{ __('messages.staff') }}</h1>
    <form class="panel grid" method="post" action="{{ route('admin.staff.store') }}">
        @csrf<label>{{ __('messages.name') }}<input name="full_name"
                required></label><label>{{ __('messages.email') }}<input type="email" name="email"
                required></label><label>{{ __('messages.phone') }}<input
                name="phone"></label><label>{{ __('messages.role') }}<select name="role">
                <option>manager</option>
                <option>cashier</option>
                <option>usher</option>
            </select></label><label>{{ __('messages.branch') }}<select name="branch_id">@foreach($branches as $b)
            <option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach
            </select></label><label>{{ __('messages.monthly_salary') }}<input name="monthly_salary" type="number" min="0"
                step="0.01" value="0"></label><label>{{ __('messages.password') }}<input name="password" type="password"
                required></label><button>{{ __('messages.add') }}</button></form>
    <div class="grid">@foreach($staff as $s)
        <article class="card">
            <h3>{{ $s->full_name }}</h3>
            <p>{{ $s->role }} · {{ $s->branch->name ?? '—' }} · {{ $s->email }}</p>
            <form method="post" action="{{ route('admin.staff.toggle', $s) }}">@csrf
                @method('patch')<button>{{ $s->active ? __('messages.disable') : __('messages.enable') }}</button></form><form method="post" action="{{ route('admin.trash.delete',['users',$s->id]) }}">@csrf @method('delete')<button>{{ __('messages.move_to_trash') }}</button></form>
    </article>@endforeach
</div>{{ $staff->links() }}@endsection