@extends('layouts.app')
@section('title', __('messages.contact_support'))
@section('content')
    <section class="panel">
        <h1>{{ __('messages.contact_support') }}</h1>
        <p>{{ __('messages.support_help') }}</p>
        @auth
            <form method="post" action="{{ route('support.store') }}" class="grid">
                @csrf
                <label>{{ __('messages.branch_optional') }}
                    <select name="branch_id">
                        <option value="">{{ __('messages.general_inquiry') }}</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('messages.ticket_subject') }}<input name="subject" required maxlength="180"
                        value="{{ old('subject') }}"></label>
                <label>{{ __('messages.ticket_message') }}
                    <textarea name="message" required minlength="10" maxlength="5000">{{ old('message') }}</textarea>
                </label>
                <button>{{ __('messages.send_inquiry') }}</button>
            </form>
            <p><a href="{{ route('support.tickets') }}">{{ __('messages.my_support_tickets') }}</a></p>
        @else
            <p><a class="btn" href="{{ route('login') }}">{{ __('messages.login_to_contact_support') }}</a></p>
        @endauth
    </section>
@endsection
