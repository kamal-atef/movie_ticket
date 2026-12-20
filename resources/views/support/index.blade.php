@extends('layouts.app')
@section('title', __('messages.support_inbox'))
@section('content')
    <h1>
        @if (auth()->user()->role === 'customer')
            {{ __('messages.my_support_tickets') }}
        @elseif(auth()->user()->role === 'customer_service')
            {{ __('messages.support_desk') }}@else{{ __('messages.support_inbox') }}
        @endif
    </h1>
    @if (auth()->user()->role === 'customer')
        <a class="btn" href="{{ route('support.form') }}">{{ __('messages.new_support_ticket') }}</a>
    @endif
    <div class="panel" style="margin-top:16px">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('messages.ticket_subject') }}</th>
                    <th>{{ __('messages.customer') }}</th>
                    <th>{{ __('messages.branch') }}</th>
                    <th>{{ __('messages.status') }}</th>
                    <th>{{ __('messages.updated') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td>{{ $ticket->id }}</td>
                        <td><a href="{{ route('support.ticket', $ticket) }}">{{ $ticket->subject }}</a></td>
                        <td>{{ $ticket->customer?->full_name ?? '—' }}</td>
                        <td>{{ $ticket->branch?->name ?? __('messages.general_inquiry') }}</td>
                        <td>{{ __('messages.ticket_status.' . $ticket->status) }}</td>
                        <td>{{ $ticket->updated_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">{{ __('messages.no_support_tickets') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        {{ $tickets->links() }}
    </div>
@endsection
