@extends('layouts.app')
@section('title', __('messages.staff_schedules'))
@section('content')
    <h1>{{ __('messages.staff_schedules') }}</h1>
    @if (auth()->user()->role === 'admin')
        <form method="get" class="panel flex">
            <select name="branch_id">
                <option value="">{{ __('messages.all_branches') }}</option>
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}" @selected($selectedBranch == $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
            <button>{{ __('messages.filter') }}</button>
        </form>
    @endif
    @forelse($staff as $employee)
        <form class="panel" method="post"
            action="{{ auth()->user()->role === 'admin' ? route('admin.schedules.store') : route('manager.schedules.save') }}">
            @csrf
            <input type="hidden" name="user_id" value="{{ $employee->id }}">
            <h2>{{ $employee->full_name }} · {{ $employee->branch->name ?? '' }}</h2>
            <label>{{ __('messages.monthly_salary') }} (EGP)<input type="number" step="0.01" min="0"
                    name="salary" value="{{ $employee->monthly_salary }}"></label>
            @foreach (__('messages.days') as $i => $day)
                @php($sched = $employee->weeklySchedules->firstWhere('weekday', $i))
                <div class="flex">
                    <label><input style="width:auto" type="checkbox" name="days[{{ $i }}][enabled]"
                            value="1" @checked($sched)> {{ $day }}</label>
                    <input type="time" name="days[{{ $i }}][starts_at]" value="{{ $sched?->starts_at }}">
                    <input type="time" name="days[{{ $i }}][ends_at]" value="{{ $sched?->ends_at }}">
                </div>
            @endforeach
            <button>{{ __('messages.save_schedule') }}</button>
        </form>
    @empty
        <div class="panel">
            <p>{{ __('messages.no_staff') }}</p>
        </div>
    @endforelse
@endsection
