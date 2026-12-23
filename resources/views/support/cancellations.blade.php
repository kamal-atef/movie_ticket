@extends('layouts.app')
@section('title', __('cancellations.support_queue'))
@section('content')
    <h1>{{ __('cancellations.support_queue') }}</h1>
    <div class="grid">
        @forelse($requests as $item)
            <article class="card">
                <h2>{{ $item->booking?->showtime?->movie?->title ?? __('messages.movie') }} · {{ $item->booking?->booking_ref }}</h2>
                <p>{{ __('messages.customer') }}: {{ $item->customer?->full_name }} · {{ __('messages.payment_method') }}: {{ $item->booking?->payment_method }}</p>
                <p>{{ __('cancellations.showtime') }}: {{ $item->booking?->showtime?->starts_at?->format('d/m/Y H:i') }}</p>
                <p><strong>{{ __('cancellations.reason') }}:</strong> {{ $item->reason }}</p>
                <p><strong>{{ __('cancellations.request_status') }}:</strong> {{ __('cancellations.status.' . $item->status) }}</p>
                @if ($item->support_note)<p>{{ __('cancellations.support_note') }}: {{ $item->support_note }}</p>@endif
                @if (in_array($item->status, ['pending_review', 'refund_failed'], true))
                    <form method="post" action="{{ route('support.cancellations.approve', $item) }}" style="display:inline-block">
                        @csrf<button>{{ $item->status === 'refund_failed' ? __('cancellations.retry_refund') : __('cancellations.approve') }}</button>
                    </form>
                    @if ($item->status === 'pending_review')
                        <form method="post" action="{{ route('support.cancellations.reject', $item) }}" class="panel" style="margin-top:10px">
                            @csrf
                            <label>{{ __('cancellations.support_note') }}<textarea name="support_note" maxlength="2000"></textarea></label>
                            <button class="secondary">{{ __('cancellations.reject') }}</button>
                        </form>
                    @endif
                @endif
                @if ($item->status === 'refund_pending')
                    <form method="post" action="{{ route('support.cancellations.confirm-refund', $item) }}" onsubmit="return confirm(@js(__('cancellations.confirm_refund_prompt')))" style="margin-top:10px">
                        @csrf<button class="secondary">{{ __('cancellations.confirm_refund') }}</button>
                    </form>
                @endif
            </article>
        @empty
            <p>{{ __('cancellations.empty') }}</p>
        @endforelse
    </div>
    {{ $requests->links() }}
@endsection
