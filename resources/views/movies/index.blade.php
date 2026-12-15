@extends('layouts.app') @section('title', __('messages.movies')) @section('content')
    <h1>{{ __('messages.movies') }}</h1>
    <form class="flex" method="get"><input name="q" placeholder="{{ __('messages.search') }}"
            value="{{ request('q') }}"><select name="genre">
            <option value="">{{ __('messages.all_genres') }}</option>@foreach($genres as $g)
            <option @selected(request('genre') === $g)>{{ $g }}</option>@endforeach
        </select><button>{{ __('messages.search') }}</button></form>
    <div class="grid" style="margin-top:20px">@foreach($movies as $movie)
        <article class="card"><a href="{{ route('movies.show', $movie) }}">@if($movie->poster_path)<img
        src="{{ asset($movie->poster_path) }}">@endif<h3>{{ $movie->title }}</h3>
                <p class="muted">{{ $movie->genre }} · {{ $movie->duration_minutes }} {{ __('messages.minutes') }}</p>
    </a></article>@endforeach
</div>{{ $movies->links() }}@endsection