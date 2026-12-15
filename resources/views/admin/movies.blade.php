@extends('layouts.app') @section('content')
    <h1>{{ __('messages.movies') }}</h1>
    <form class="panel grid" method="post" enctype="multipart/form-data" action="{{ route('admin.movies.store') }}">
        @csrf@foreach(['title', 'title_ar', 'genre', 'language', 'rating', 'duration_minutes', 'release_date', 'trailer_url'] as $field)<label>{{ __('messages.' . $field) }}<input
        name="{{ $field }}"></label>@endforeach<label>{{ __('messages.synopsis') }}<textarea
                name="synopsis"></textarea></label><label>{{ __('messages.synopsis_ar') }}<textarea
                name="synopsis_ar"></textarea></label><label>{{ __('messages.poster') }}<input type="file" name="poster"
                accept="image/*"></label><label><input type="checkbox" name="active" value="1" checked>
            {{ __('messages.active') }}</label><button>{{ __('messages.add') }}</button></form>
    <div class="grid">@foreach($movies as $m)
        <div class="card">
            <h3>{{ $m->title }}</h3><a class="btn secondary"
                href="{{ route('admin.movies.edit', $m) }}">{{ __('messages.edit') }}</a>
            <p>{{ $m->genre }} · {{ $m->duration_minutes }}</p>
            <form method="post" action="{{ route('admin.movies.toggle', $m) }}">@csrf
                @method('patch')<button>{{ $m->active ? __('messages.disable') : __('messages.enable') }}</button></form><form method="post" action="{{ route('admin.trash.delete',['movies',$m->id]) }}">@csrf @method('delete')<button>{{ __('messages.move_to_trash') }}</button></form>
    </div>@endforeach
</div>{{ $movies->links() }}@endsection