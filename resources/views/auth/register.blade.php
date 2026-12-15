@extends('layouts.app') @section('title', __('messages.register')) @section('content')
    <div class="panel" style="max-width:480px;margin:40px auto">
        <h1>{{ __('messages.create_account') }}</h1>
        <form method="post" action="{{ route('auth.register') }}">@csrf<label>{{ __('messages.name') }}</label><input
                name="full_name" required value="{{ old('full_name') }}"><label>{{ __('messages.email') }}</label><input
                name="email" type="email" required
                value="{{ old('email') }}"><label>{{ __('messages.phone') }}</label><input
                name="phone"><label>{{ __('messages.password') }}</label><input name="password" type="password"
                required><label>{{ __('messages.confirm_password') }}</label><input name="password_confirmation"
                type="password" required>
            <p><button>{{ __('messages.register') }}</button></p>
        </form>
</div>@endsection