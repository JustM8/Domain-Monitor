@extends('layouts.portal')
@section('page_title', auth()->user()->canPortal('support.write') ? __('portal.support.client_edit') : 'Клієнт підтримки')

@section('content')
<div class="adm-ui support-ui">
<div class="portal-card p-4 support-form-panel">
    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
        <div>
            <h1 class="h4 mb-1">{{ auth()->user()->canPortal('support.write') ? __('portal.support.client_edit') : 'Клієнт підтримки' }}: {{ $client->displayName() }}</h1>
            <div class="portal-soft small">{{ $client->telegram_username ? '@' . ltrim($client->telegram_username, '@') : __('portal.empty') }}</div>
        </div>
        @can('support.read')<a class="btn btn-outline-secondary" href="{{ route('portal.support.clients.index') }}">{{ __('portal.support.clients') }}</a>@endcan
    </div>

    <form data-ui-form method="POST" action="{{ route('portal.support.clients.update', $client) }}">
        @csrf
        <x-ui.validation-summary />
        @method('PUT')
        @include('portal.support.clients._form', ['client' => $client, 'companies' => $companies])
        <div class="mt-4">
            @can('support.write')<button class="btn btn-primary">{{ __('portal.save') }}</button>@endcan
        </div>
    </form>
</div>
</div>
@endsection
