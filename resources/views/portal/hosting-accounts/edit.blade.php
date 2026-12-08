@extends('layouts.portal')
@section('page_title', __('portal.hosting_accounts'))
@section('content')
<div class="adm-ui access-ui">
<x-ui.page-header :title="(auth()->user()->canPortal('hosting-accounts.write') ? __('portal.edit') : 'Перегляд').': '.$account->title" subtitle="Поточні дані та форма зміни доступу.">
<x-slot:actions>@can('hosting-accounts.read')<x-ui.button variant="outline" :href="route('portal.hosting-accounts.index')" icon="arrow-left">До списку</x-ui.button>@endcan
@can('hosting-accounts.write')<x-ui.button href="#access-edit-form" variant="outline">Редагувати дані</x-ui.button>@endcan
</x-slot:actions></x-ui.page-header>
<x-ui.validation-summary />
<div class="access-detail-grid"><aside class="portal-card access-read-card"><h2 class="h5">Поточні дані</h2><p class="adm-field-help">{{ __('portal.read_only_view') }}</p><div class="vstack gap-3">
                <div>
                    <div class="portal-soft small">{{ __('portal.company') }}</div>
                    <div class="fw-semibold">{{ $account->company?->name ?? __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.hosting') }}</div>
                    <div class="fw-semibold">{{ $account->hosting?->name }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.linked_sites') }}</div>
                    <div class="d-flex flex-wrap gap-1">
                        @forelse($account->sites as $site)
                            <span class="badge text-bg-light border">{{ $site->name }}</span>
                        @empty
                            <span class="portal-soft">{{ __('portal.empty') }}</span>
                        @endforelse
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="portal-soft small">{{ __('portal.login_label') }}</div>
                        <div class="fw-semibold">{{ $account->login ?? __('portal.empty') }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="portal-soft small">{{ __('portal.ssh_host') }}</div>
                        <div class="fw-semibold">{{ $account->ssh_host ?? __('portal.empty') }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="portal-soft small">{{ __('portal.ssh_login') }}</div>
                        <div class="fw-semibold">{{ $account->ssh_login ?? __('portal.empty') }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="portal-soft small">{{ __('portal.ssh_port') }}</div>
                        <div class="fw-semibold">{{ $account->ssh_port ?? __('portal.empty') }}</div>
                    </div>
                </div>
                <div>
                    @if($passwordValue)
                        <x-ui.secret-field id="hosting-password-view" :label="__('portal.password')" :secret="$passwordValue" display-only />
                    @else
                        <div class="portal-soft small">{{ __('portal.password') }}</div>
                        <div class="fw-semibold">{{ __('portal.empty') }}</div>
                    @endif
                    @if($sshPasswordValue)
                        <x-ui.secret-field id="hosting-ssh-password-view" :label="__('portal.ssh_password')" :secret="$sshPasswordValue" display-only />
                    @else
                        <div class="portal-soft small">{{ __('portal.ssh_password') }}</div>
                        <div class="fw-semibold">{{ __('portal.empty') }}</div>
                    @endif
                </div>
</div>@if($account->note)<div class="access-note mt-3"><div class="portal-soft small">{{ __('portal.note') }}</div><div>{{ $account->note }}</div></div>@endif</aside><section class="access-editor">
@cannot('hosting-accounts.write')<p class="alert alert-info">Перегляд без редагування. Ваші права не дозволяють зберігати зміни.</p>@endcannot
<form id="access-edit-form" data-ui-form method="POST" action="{{ route('portal.hosting-accounts.update', $account) }}">
@csrf
@method('PUT')
@include('portal.hosting-accounts.fields')
@can('hosting-accounts.write')<div class="access-form-actions"><button class="btn btn-primary">{{ __('portal.save') }}</button><a class="btn btn-outline-secondary" href="{{ route('portal.hosting-accounts.index') }}">До списку</a></div>@endcan
</form>
</section></div>
</div>
@endsection
