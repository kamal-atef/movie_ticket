@extends('layouts.app')
@section('title', $branch->exists ? __('messages.edit_branch') : __('messages.add_branch'))
@section('content')
<h1>{{ $branch->exists ? __('messages.edit_branch') : __('messages.add_branch') }}</h1>
<form class="panel" method="post" action="{{ $branch->exists ? route('admin.branches.update', $branch) : route('admin.branches.store') }}">
    @csrf
    @if($branch->exists)
        @method('put')
    @endif
    <div class="grid">
        <label>{{ __('messages.name') }}<input name="name" required value="{{ old('name', $branch->name) }}"></label>
        <label>{{ __('messages.code') }}<input name="code" required value="{{ old('code', $branch->code) }}"></label>
        <label>{{ __('messages.address') }}<input name="address" required value="{{ old('address', $branch->address) }}"></label>
        <label>{{ __('messages.phone') }}<input name="phone" value="{{ old('phone', $branch->phone) }}"></label>
        <label>{{ __('messages.ticket_price') }}<input name="ticket_price" type="number" min="1" step="0.01" required value="{{ old('ticket_price', $branch->ticket_price ?? 150) }}"></label>
    </div>
    <h2>{{ __('messages.branch_hours') }}</h2>
    @foreach(__('messages.days') as $i => $day)
        @php($h = $hours[$i] ?? null)
        <div class="flex">
            <b>{{ $day }}</b>
            <label><input style="width:auto" type="checkbox" name="hours[{{ $i }}][closed]" value="1" @checked(old("hours.$i.closed", $h?->is_closed))> {{ __('messages.closed') }}</label>
            <input type="time" name="hours[{{ $i }}][opens_at]" value="{{ old("hours.$i.opens_at", $h?->opens_at ?? '10:00') }}">
            <input type="time" name="hours[{{ $i }}][closes_at]" value="{{ old("hours.$i.closes_at", $h?->closes_at ?? '02:00') }}">
        </div>
    @endforeach
    @if($branch->exists)
        <label><input style="width:auto" type="checkbox" name="active" value="1" @checked($branch->active)> {{ __('messages.active') }}</label>
    @endif
    <button>{{ __('messages.save') }}</button>
</form>
@endsection
