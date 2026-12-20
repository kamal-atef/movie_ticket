@extends('layouts.app') @section('content')
    <h1>{{ __('messages.my_schedule') }}</h1>
    <div class="panel">
        <h2>{{ __('messages.monthly_salary') }}: {{ number_format($user->monthly_salary, 2) }} EGP</h2>
        <table class="table">
            <tr>
                <th>{{ __('messages.day') }}</th>
                <th>{{ __('messages.starts_at') }}</th>
                <th>{{ __('messages.ends_at') }}</th>
            </tr>
            @foreach (__('messages.days') as $i => $day)
                @php($s = $user->weeklySchedules->firstWhere('weekday', $i))
                <tr>
                    <td>{{ $day }}</td>
                    <td>{{ $s?->starts_at ?? '—' }}</td>
                    <td>{{ $s?->ends_at ?? '—' }}</td>
                </tr>
            @endforeach
        </table>
    </div>
@endsection
