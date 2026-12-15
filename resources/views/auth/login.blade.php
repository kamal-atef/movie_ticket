@extends('layouts.app') @section('title', __('messages.login')) @section('content')
    <div class="panel" style="max-width:480px;margin:40px auto">
        <h1>{{ __('messages.login') }}</h1>
        <form method="post" action="{{ route('auth.login') }}">@csrf<label>{{ __('messages.email') }}</label><input
                name="email" type="email" required
                value="{{ old('email') }}"><label>{{ __('messages.password') }}</label><input name="password"
                type="password" required>
            <p><button>{{ __('messages.login') }}</button></p><a
                href="{{ route('register') }}">{{ __('messages.register') }}</a>
        </form>
</div>@endsection