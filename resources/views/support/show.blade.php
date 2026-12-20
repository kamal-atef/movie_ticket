@extends('layouts.app')
@section('title', $ticket->subject)
@section('content')
    <a class="btn secondary" href="{{ url()->previous() }}">← {{ __('messages.back') }}</a>
    <section class="panel" style="margin-top:16px">
        <div class="flex">
            <h1>{{ $ticket->subject }}</h1><span class="card">{{ __('messages.ticket_status.' . $ticket->status) }}</span>
        </div>
        <p>{{ __('messages.customer') }}: {{ $ticket->customer?->full_name ?? '—' }} · {{ __('messages.branch') }}:
            {{ $ticket->branch?->name ?? __('messages.general_inquiry') }}</p>
        <article class="card"><strong>{{ $ticket->customer?->full_name ?? __('messages.customer') }}</strong>
            <p>{{ $ticket->message }}</p><small>{{ $ticket->created_at?->format('d/m/Y H:i') }}</small>
        </article>
        @foreach ($ticket->replies as $reply)
            <article class="card" style="margin:12px 0 12px 28px">
                <strong>{{ $reply->user?->full_name ?? __('messages.customer_service') }}</strong>
                <p>{{ $reply->body }}</p><small>{{ $reply->created_at?->format('d/m/Y H:i') }}</small>
            </article>
        @endforeach
        <form method="post" action="{{ route('support.reply', $ticket) }}" class="panel">
            @csrf
            <label>{{ __('messages.reply') }}
                <textarea name="body" required minlength="2" maxlength="5000"></textarea>
            </label>
            @if (in_array(auth()->user()->role, ['admin', 'manager', 'customer_service'], true))
                <label>{{ __('messages.status') }}
                    <select name="status">
                        @foreach (['in_progress', 'waiting_customer', 'resolved', 'closed'] as $status)
                            <option value="{{ $status }}" @selected($ticket->status === $status)>
                                {{ __('messages.ticket_status.' . $status) }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            <button>{{ __('messages.send_reply') }}</button>
        </form>
    </section>
@endsection
