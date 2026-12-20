@extends('layouts.app')
@section('title', __('messages.movies'))
@section('content')
    <h1>{{ __('messages.movies') }}</h1>
    <form class="panel grid" method="post" enctype="multipart/form-data" action="{{ route('admin.movies.store') }}">
        @csrf
        @foreach (['title', 'title_ar', 'genre', 'language', 'rating', 'duration_minutes', 'release_date', 'trailer_url'] as $field)
            <label>{{ __('messages.' . $field) }}<input name="{{ $field }}" value="{{ old($field) }}"
                    @if (in_array($field, ['title', 'genre', 'language', 'duration_minutes'], true)) required @endif></label>
        @endforeach
        <label>{{ __('messages.synopsis') }}
            <textarea name="synopsis" required>{{ old('synopsis') }}</textarea>
        </label>
        <label>{{ __('messages.synopsis_ar') }}
            <textarea name="synopsis_ar">{{ old('synopsis_ar') }}</textarea>
        </label>
        <label>{{ __('messages.poster') }}<input type="file" name="poster" accept="image/*"></label>
        <label><input style="width:auto" type="checkbox" name="active" value="1" checked>
            {{ __('messages.active') }}</label>
        <button>{{ __('messages.add') }}</button>
    </form>
    <div class="grid">
        @foreach ($movies as $m)
            <article class="card">
                @if ($m->poster_path)
                    <img src="{{ asset($m->poster_path) }}" alt="{{ $m->title }}">
                @endif
                <h3>{{ $m->title }}</h3>
                <p>{{ $m->genre }} · {{ $m->duration_minutes }} {{ __('messages.minutes') }}</p>
                <div class="flex">
                    <a class="btn secondary" href="{{ route('admin.movies.edit', $m) }}">{{ __('messages.edit') }}</a>
                    <form method="post" action="{{ route('admin.movies.toggle', $m) }}">
                        @csrf
                        @method('patch')
                        <button
                            class="secondary">{{ $m->active ? __('messages.disable') : __('messages.enable') }}</button>
                    </form>
                    <form method="post" action="{{ route('admin.trash.delete', ['movies', $m->id]) }}">
                        @csrf
                        @method('delete')
                        <button>{{ __('messages.move_to_trash') }}</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>
    {{ $movies->links() }}
@endsection
