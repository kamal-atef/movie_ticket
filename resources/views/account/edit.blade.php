@extends('layouts.app') @section('content')
    <h1>{{ __('messages.account') }}</h1>
    <div class="panel">
        <h2>{{ auth()->user()->full_name }}</h2>
        <p>{{ auth()->user()->email }}</p>
        <form method="post" action="{{ route('account.password') }}">@csrf
            @method('put')<label>{{ __('messages.current_password') }}<input type="password"
                    name="current_password"></label><label>{{ __('messages.new_password') }}<input type="password"
                    name="password"></label><label>{{ __('messages.confirm_password') }}<input type="password"
                    name="password_confirmation"></label><button>{{ __('messages.save') }}</button></form>
    </div>
@endsection
