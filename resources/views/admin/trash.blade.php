@extends('layouts.app') @section('title', __('messages.trash')) @section('content')
<h1>
    {{ __('messages.trash') }}</h1>
<p class="muted">{{ __('messages.trash_help') }}</p>
<div class="grid">
    @foreach ($cards as $card)
        <a class="card" href="{{ route('admin.trash.index', ['type' => $card['key']]) }}"><span>{{ $card['title'] }}</span>
            <h2>{{ $card['count'] }}</h2>
        </a>
    @endforeach
</div>
<section class="panel">
    <h2>{{ $types[$selected]['title'] }}</h2>
    <table class="table">
        <thead>
            <tr>
                <th>{{ __('messages.item') }}</th>
                <th>{{ __('messages.deleted_at') }}</th>
                <th>{{ __('messages.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr>
                    <td>{{ $item->_trash_label }}</td>
                    <td>{{ $item->deleted_at }}</td>
                    <td class="flex">
                        <form method="post" action="{{ route('admin.trash.restore', [$selected, $item->id]) }}">
                            @csrf<button class="secondary">{{ __('messages.restore') }}</button></form>
                        <form method="post" action="{{ route('admin.trash.force', [$selected, $item->id]) }}"
                            onsubmit="return confirm('{{ __('messages.confirm_permanent_delete') }}')">@csrf
                            @method('delete')<button>{{ __('messages.delete_permanently') }}</button></form>
                    </td>
            </tr>@empty<tr>
                    <td colspan="3">{{ __('messages.trash_empty') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>{{ $items->links() }}
</section>@endsection
