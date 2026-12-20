@extends('layouts.app') @section('content')
    <h1>
        {{ __('messages.edit') }} · {{ $movie->title }}</h1>
    <form class="panel grid" method="post" enctype="multipart/form-data" action="{{ route('admin.movies.update', $movie) }}">
        @csrf
        @method('put')@foreach (['title', 'title_ar', 'genre', 'language', 'rating', 'duration_minutes', 'release_date', 'trailer_url'] as $field)
            <label>{{ __('messages.' . $field) }}<input name="{{ $field }}"
                    value="{{ old($field, $movie->$field) }}"></label>
        @endforeach
        <label>{{ __('messages.synopsis') }}
            <textarea name="synopsis">{{ old('synopsis', $movie->synopsis) }}</textarea>
        </label><label>{{ __('messages.synopsis_ar') }}
            <textarea name="synopsis_ar">{{ old('synopsis_ar', $movie->synopsis_ar) }}</textarea>
        </label><label>{{ __('messages.poster') }}<input type="file" name="poster" accept="image/*"></label><label><input
                type="checkbox" name="active" value="1" @checked(old('active', $movie->active))>
            {{ __('messages.active') }}</label><button>{{ __('messages.save') }}</button>
    </form>
@endsection
