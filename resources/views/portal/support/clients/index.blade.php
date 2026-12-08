@extends('layouts.portal')

@section('content')
<div class="adm-ui support-ui">
<div class="portal-card p-4 mb-3">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap portal-list-toolbar">
        <div>
            <h1 class="h4 mb-1">{{ __('portal.support.clients') }}</h1>
            <div class="portal-soft small">Клієнти, їх компанії та статус верифікації по Telegram.</div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap portal-list-toolbar-actions">
            <form method="GET" class="d-flex gap-2 portal-list-search">
                <label for="support-client-search" class="visually-hidden">Пошук клієнта</label><input id="support-client-search" type="search" name="search" class="form-control" value="{{ $search }}" placeholder="{{ __('portal.search') }}">
                <button class="btn btn-outline-secondary">{{ __('portal.find') }}</button>
            </form>
            @can('support.write')<a class="btn btn-primary" href="{{ route('portal.support.clients.add') }}">{{ __('portal.support.client_new') }}</a>@endcan
        </div>
    </div>
</div>

<div class="portal-card p-0 overflow-hidden">
    
        <x-ui.table caption="Клієнти підтримки" scroll-navigation region-id="support-support-client-table" table-class="" class="table align-middle mb-0 support-directory support-client-table">
            <x-slot:head>
            <tr>
                <th scope="col">{{ __('portal.support.client') }}</th>
                <th scope="col">{{ __('portal.company') }}</th>
                <th scope="col">{{ __('portal.support.telegram') }}</th>
                <th scope="col">{{ __('portal.support.state') }}</th>
                <th scope="col">{{ __('portal.description') }}</th>
                <th scope="col">Остання активність</th>
                <th scope="col">{{ __('portal.actions') }}</th>
            </tr>
            </x-slot:head>
            
            @forelse($clients as $client)
                <tr>
                    <td data-label="Клієнт">
                        <div class="fw-semibold">{{ $client->displayName() }}</div>
                        <div class="small portal-soft">
                            {{ $client->email ?? __('portal.empty') }}
                            @if($client->phone)
                                · {{ $client->phone }}
                            @endif
                        </div>
                    </td>
                    <td data-label="Компанія">
                        <div class="fw-semibold">{{ $client->companyDisplayName() }}</div>
                        @if(filled($client->company_name))<div class="small portal-soft">Назва клієнта: {{ $client->company_name }}</div>@endif
                        @if($client->requiresCompanyValidation())
                            <div class="small text-warning">Потрібна валідація адміном</div>
                        @endif
                    </td>
                    <td data-label="Telegram">
                        <div class="fw-semibold">{{ $client->telegram_username ? '@' . ltrim($client->telegram_username, '@') : __('portal.empty') }}</div>
                        <div class="small portal-soft">{{ $client->telegram_chat_id }}</div>
                    </td>
                    <td data-label="Стан">{{ $client->stateLabel() }}</td>
                    <td data-label="Опис">
                        @if(filled($client->description))
                        <div class="small support-preview">{{ \Illuminate\Support\Str::limit($client->description, 100) }}</div>
                        <button type="button" class="btn btn-sm btn-link px-0" data-bs-toggle="modal" data-bs-target="#supportClientDescription" data-support-description="{{ $client->description }}" data-support-client="{{ $client->displayName() }}">Повний опис</button>
                        <noscript><p class="small">{{ $client->description }}</p></noscript>
                        @else<span class="portal-soft">{{ __('portal.empty') }}</span>@endif
                    </td>
                    <td data-label="Остання активність" class="text-nowrap">{{ \App\Modules\Shared\Support\PortalTime::display($client->last_active_at, 'd.m.Y H:i', __('portal.empty')) }}</td>
                    <td data-label="Дії" class="text-nowrap">
                        @can('support.read')<a class="btn btn-sm btn-primary" href="{{ route('portal.support.clients.edit', $client) }}">Відкрити <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>@endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="portal-soft">{{ __('portal.empty') }}</td>
                </tr>
            @endforelse
            
        </x-ui.table>
    <div class="p-3">
        {{ $clients->links() }}
    </div>
</div>
<x-ui.modal id="supportClientDescription" title="Опис клієнта"><p class="fw-semibold" data-support-description-name></p><div class="support-message-body" data-support-description-body></div></x-ui.modal>
</div>
@endsection
