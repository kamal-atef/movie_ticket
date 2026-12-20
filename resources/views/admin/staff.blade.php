@extends('layouts.app')
@section('title', __('messages.staff'))
@section('content')
    <h1>{{ __('messages.staff') }}</h1>
    <form class="panel grid" method="post" action="{{ route('admin.staff.store') }}">
        @csrf
        <label>{{ __('messages.name') }}<input name="full_name" required value="{{ old('full_name') }}"></label>
        <label>{{ __('messages.email') }}<input type="email" name="email" required value="{{ old('email') }}"></label>
        <label>{{ __('messages.phone') }}<input name="phone" value="{{ old('phone') }}"></label>
        <label>{{ __('messages.role') }}
            <select name="role" required>
                @foreach (['manager', 'cashier', 'usher', 'customer_service'] as $role)
                    <option value="{{ $role }}" @selected(old('role', 'manager') === $role)>{{ __('messages.' . $role) }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('messages.branch') }}
            <select name="branch_id">
                <option value="">{{ __('messages.central_support') }}</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(old('branch_id') == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </label>
        <label>{{ __('messages.monthly_salary') }}<input name="monthly_salary" type="number" min="0" step="0.01"
                value="{{ old('monthly_salary', 0) }}"></label>
        <label>{{ __('messages.password') }}<input name="password" type="password" required minlength="8"></label>
        <button>{{ __('messages.add') }}</button>
    </form>
    <p class="muted">{{ __('messages.customer_service_access_help') }}</p>
    <div class="grid">
        @foreach ($staff as $member)
            <article class="card">
                <h3>{{ $member->full_name }}</h3>
                <p>{{ __('messages.' . $member->role) }} · {{ $member->branch->name ?? __('messages.central_support') }} ·
                    {{ $member->email }}</p>
                <p>{{ __('messages.monthly_salary') }}: {{ number_format($member->monthly_salary, 2) }} EGP</p>
                <div class="flex">
                    <form method="post" action="{{ route('admin.staff.toggle', $member) }}">
                        @csrf
                        @method('patch')
                        <button
                            class="secondary">{{ $member->active ? __('messages.disable') : __('messages.enable') }}</button>
                    </form>
                    <form method="post" action="{{ route('admin.trash.delete', ['users', $member->id]) }}">
                        @csrf
                        @method('delete')
                        <button>{{ __('messages.move_to_trash') }}</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>
    {{ $staff->links() }}
@endsection
