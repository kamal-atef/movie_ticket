@extends('layouts.app') @section('title', __('messages.my_bookings')) @section('content')
<h1>{{ __('messages.my_bookings') }}</h1>
<div class="grid">
    @forelse($bookings as $b)
        <article class="card">
            <h3>{{ $b->showtime->movie->title }}</h3>
            <p>{{ $b->booking_ref }} · {{ $b->showtime->starts_at->format('d/m/Y H:i') }}</p>
            <p>{{ __('messages.status') }}: {{ $b->status }} · {{ number_format($b->total_amount, 2) }} EGP</p><a
                class="btn" href="{{ route('bookings.invoice', $b->booking_ref) }}">{{ __('messages.invoice') }}</a>
            @php($cancellation = $b->cancellationRequests->sortByDesc('id')->first())
            @if ($cancellation && $cancellation->status !== 'rejected')
                <p><strong>{{ __('cancellations.request_status') }}:</strong> {{ __('cancellations.status.' . $cancellation->status) }}</p>
                @if ($cancellation->support_note)<p>{{ $cancellation->support_note }}</p>@endif
            @endif
            @if ((!$cancellation || $cancellation->status === 'rejected') && $b->status === 'confirmed' && $b->showtime->starts_at->isFuture())
                <details style="margin-top:14px">
                    <summary class="btn secondary">{{ __('cancellations.request_button') }}</summary>
                    <form method="post" action="{{ route('bookings.cancellation.store', $b) }}" class="panel" style="margin-top:12px">
                        @csrf
                        <label>{{ __('cancellations.reason') }}<textarea name="reason" required minlength="8" maxlength="2000"></textarea></label>
                        <p class="muted">{{ $b->payment_method === 'card' ? __('cancellations.card_review_notice') : __('cancellations.cash_review_notice') }}</p>
                        <button>{{ __('cancellations.submit_request') }}</button>
                    </form>
                </details>
            @endif
    </article>@empty<p>{{ __('messages.no_bookings') }}</p>
    @endforelse
</div>{{ $bookings->links() }}@endsection
