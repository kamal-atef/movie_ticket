@extends('layouts.app') @section('title', 'CineStar') @section('content')
<section class="panel" style="padding:45px">
    <p class="muted">{{ __('messages.cinema_experience') }}</p>
    <h1>{{ __('messages.now_showing') }}</h1><a class="btn"
        href="{{ route('movies.index') }}">{{ __('messages.explore_movies') }}</a>
</section>
<h2>{{ __('messages.now_showing') }}</h2>
<div class="grid">
    @foreach ($movies as $movie)
        <article class="card"><a href="{{ route('movies.show', $movie) }}">
                @if ($movie->poster_path)
                    <img src="{{ asset($movie->poster_path) }}">
                @endif
                <div class="movie-card-heading">
                    <h3>{{ app()->getLocale() === 'ar' && $movie->title_ar ? $movie->title_ar : $movie->title }}</h3>
                    @include('movies.partials.rating', ['movie' => $movie])
                </div>
                <p class="muted">{{ $movie->genre }} · {{ $movie->duration_minutes }} {{ __('messages.minutes') }}</p>
            </a></article>
    @endforeach
</div>{{ $movies->links() }}@endsection
