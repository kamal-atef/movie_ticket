@extends('layouts.app')
@section('title', __('messages.branch_directory'))
@section('content')
    <h1>{{ __('messages.branch_directory') }}</h1>
    <div class="grid">
        @forelse($branches as $branch)
            <article class="card">
                <h2><a href="{{ route('branches.show', $branch) }}">{{ $branch->name }}</a></h2>
                <p>{{ $branch->address }}</p>
                <p>{{ __('messages.average_rating') }}: {{ number_format((float) $branch->reviews_avg_rating, 1) }} ★
                    ({{ $branch->reviews_count }})</p>
                <a class="btn secondary" href="{{ route('branches.show', $branch) }}">{{ __('messages.read_reviews') }}</a>
            </article>
        @empty
            <p>{{ __('messages.no_branches') }}</p>
        @endforelse
    </div>
    {{ $branches->links() }}
@endsection
