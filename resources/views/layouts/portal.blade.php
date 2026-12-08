@php
    $monitoringUi = request()->routeIs('portal.monitoring.*');
    $sections = [
        ['portal.support.companies.*','ui.support_companies','portal.support.companies.index'],
        ['portal.support.clients.*','support_clients','portal.support.clients.index'],
        ['portal.support.analytics','support_analytics','portal.support.analytics'],
        ['portal.support.settings','support_settings','portal.support.settings'],
        ['portal.support.*','support_tickets','portal.support.index'],
        ['portal.monitoring.*','monitoring','portal.monitoring.index'],
        ['portal.sites.*','sites','portal.sites.index'], ['portal.companies.*','companies','portal.companies.index'],
        ['portal.statuses.*','statuses','portal.statuses.index'], ['portal.ftp.*','ftp','portal.ftp.index'],
        ['portal.hosting-accounts.*','hosting_accounts','portal.hosting-accounts.index'], ['portal.hosting.*','hosting','portal.hosting.index'],
        ['portal.users.*','users','portal.users.index'], ['portal.activity.*','activity','portal.activity.index'],
        ['portal.trash.*','trash','portal.trash.index'], ['portal.profile.*','profile','portal.profile.edit'],
        ['portal.dashboard','dashboard','portal.dashboard'],
    ];
    $sectionTitle = __('portal.shell.breadcrumb_portal');
    $sectionUrl = null;
    foreach($sections as [$pattern,$label,$route]) {
        if(request()->routeIs($pattern)) { $sectionTitle = (str_starts_with($label, 'ui.') ? __($label) : __('portal.shell.'.$label)); $sectionUrl = route($route); break; }
    }
    $pageTitle = trim($__env->yieldContent('page_title')) ?: $sectionTitle;
    $notificationItems = auth()->user()->canPortal('activity.read')
        ? \App\Modules\Shared\Models\ActivityLog::with(['user','subject'])->latest()->limit(6)->get()->map(fn($activity)=>[
            'title'=>$activity->actionLabel(),
            'subtitle'=>trim(($activity->user?->displayName() ?? __('portal.system')).' | '.$activity->created_at?->diffForHumans()),
        ]) : collect();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_','-',app()->getLocale()) }}">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} · {{ __('portal.shell.brand') }}</title>
    @include('layouts.partials.theme-bootstrap')
    @include('layouts.partials.assets')
    @stack('styles')
</head>
<body class="portal-body portal-shell-v2 {{ $monitoringUi ? 'monitoring-page' : 'portal-legacy-page' }}" data-theme="light" data-loading-text="{{ __('portal.shell.loading') }}">
<script>document.body.dataset.theme=document.documentElement.dataset.theme;</script>
<x-ui.scope :message-view="$monitoringUi ? 'portal.monitoring.ui-message' : null">
<a class="adm-skip-link" href="#portal-main">{{ __('ui.skip_to_main') }}</a>
<div class="portal-shell">
    <button class="adm-nav-backdrop" type="button" aria-label="{{ __('portal.shell.close_menu') }}" tabindex="-1" hidden></button>
    @include('layouts.partials.sidebar')
    <main class="portal-main" id="portal-main" tabindex="-1">
        <div class="portal-content">
            @include('layouts.partials.header')
            @include('layouts.partials.flash')
            @yield('content')
        </div>
    </main>
</div>
@if($monitoringUi)
<div class="monitoring-ui"><x-ui.confirm-dialog id="admConfirmModal" /></div>
@else
<div class="modal fade" id="deleteConfirmModal" data-ui-modal tabindex="-1" aria-labelledby="deleteConfirmModal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteConfirmModal-title" data-delete-modal-title>{{ __('portal.confirm_delete_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('portal.shell.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="fw-semibold mb-2" data-delete-modal-subject></div>
                <div class="portal-soft" data-delete-modal-message>{{ __('portal.confirm_delete_message') }}</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('portal.shell.close') }}</button>
                <button type="button" class="btn btn-danger" data-delete-modal-confirm>{{ __('portal.confirm_delete_action') }}</button>
            </div>
        </div>
    </div>
</div>
@include('layouts.partials.legacy-scripts')
@endif
</x-ui.scope>
@stack('scripts')
</body>
</html>


