@extends('layouts.portal')
@section('page_title', __('portal.ftp_list'))
@section('content')
<div class="adm-ui access-ui">
<x-ui.page-header :title="(auth()->user()->canPortal('ftp.write') ? __('portal.edit') : 'Перегляд').': '.$account->host" subtitle="Поточні дані та форма зміни доступу.">
<x-slot:actions>@can('ftp.read')<x-ui.button variant="outline" :href="route('portal.ftp.index')" icon="arrow-left">До списку</x-ui.button>@endcan
@can('ftp.write')<x-ui.button href="#access-edit-form" variant="outline">Редагувати дані</x-ui.button>@endcan
</x-slot:actions></x-ui.page-header>
<x-ui.validation-summary />
<div class="access-detail-grid"><aside class="portal-card access-read-card"><h2 class="h5">Поточні дані</h2><p class="adm-field-help">{{ __('portal.read_only_view') }}</p><div class="vstack gap-3">
                <div>
                    <div class="portal-soft small">{{ __('portal.company') }}</div>
                    <div class="fw-semibold">{{ $account->company?->name ?? __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.linked_sites') }}</div>
                    <div class="d-flex flex-wrap gap-1">
                        @forelse($account->sites as $site)
                            <span class="badge text-bg-light border">{{ $site->name }}</span>
                        @empty
                            <span class="fw-semibold">{{ $account->site?->name ?? __('portal.empty') }}</span>
                        @endforelse
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="portal-soft small">{{ __('portal.host') }}</div>
                        <div class="fw-semibold">{{ $account->host }}:{{ $account->port }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="portal-soft small">{{ __('portal.login_label') }}</div>
                        <div class="fw-semibold">{{ $account->login ?? __('portal.empty') }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="portal-soft small">{{ __('portal.path') }}</div>
                        <div class="fw-semibold">{{ $account->path ?? __('portal.empty') }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="portal-soft small">{{ __('portal.requires_ip_access') }}</div>
                        <div class="fw-semibold">
                            {{ $account->requires_ip_access ? __('portal.yes') : __('portal.no') }}
                        </div>
                    </div>
                </div>
                <div>
                    @if($passwordValue)
                        <x-ui.secret-field id="ftp-password-view" :label="__('portal.password')" :secret="$passwordValue" display-only />
                    @else
                        <div class="portal-soft small">{{ __('portal.password') }}</div>
                        <div class="fw-semibold">{{ __('portal.empty') }}</div>
                    @endif
                </div>
</div>
@if($passwordValue)
@can('ftp.read')<a class="btn btn-outline-secondary mt-3" href="{{ route('portal.ftp.filezilla', $account) }}"><i class="bi bi-filetype-xml" aria-hidden="true"></i>{{ __('portal.filezilla_export') }}</a>@endcan
@endif
@if($account->note)<div class="access-note mt-3"><div class="portal-soft small">{{ __('portal.note') }}</div><div>{{ $account->note }}</div></div>@endif
</aside><section class="access-editor">
@cannot('ftp.write')<p class="alert alert-info">Перегляд без редагування. Ваші права не дозволяють зберігати зміни.</p>@endcannot
<form id="access-edit-form" data-ui-form method="POST" action="{{ route('portal.ftp.update', $account) }}">
@csrf
@method('PUT')
@include('portal.ftp.fields')
@can('ftp.write')<div class="access-form-actions"><button class="btn btn-primary">{{ __('portal.save') }}</button><a class="btn btn-outline-secondary" href="{{ route('portal.ftp.index') }}">До списку</a></div>@endcan
</form>
</section></div>
</div>
@endsection
