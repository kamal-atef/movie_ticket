@extends('layouts.app') @section('content')
    <div class="flex">
        <h1>{{ __('messages.branches') }}</h1><a class="btn"
            href="{{ route('admin.branches.create') }}">{{ __('messages.add') }}</a>
    </div>
    <div class="grid">@foreach($branches as $b)
        <article class="card">
            <h3>{{ $b->name }}</h3>
            <p>{{ $b->code }} · {{ $b->address }}</p>
            <p>{{ __('messages.halls') }}: {{ $b->auditoriums_count }} · {{ __('messages.staff') }}: {{ $b->staff_count }}
            </p><a class="btn secondary" href="{{ route('admin.branches.edit', $b) }}">{{ __('messages.edit') }}</a>
            <form method="post" action="{{ route('admin.branches.toggle', $b) }}">@csrf @method('patch')<button
                    class="secondary">{{ $b->active ? __('messages.disable') : __('messages.enable') }}</button></form>
            <form method="post" action="{{ route('admin.trash.delete',['branches',$b->id]) }}">@csrf @method('delete')<button>{{ __('messages.move_to_trash') }}</button></form>
    </article>@endforeach
</div>{{ $branches->links() }}@endsection