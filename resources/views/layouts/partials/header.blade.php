<header class="portal-topbar adm-shell-header">
    <div class="adm-header-context d-flex align-items-center gap-3">
        <button class="adm-nav-open" type="button" aria-controls="portal-navigation" aria-expanded="false" aria-label="{{ __('portal.shell.open_menu') }}"><i class="bi bi-list" aria-hidden="true"></i></button>
        <button class="adm-sidebar-toggle" type="button" aria-controls="portal-navigation" aria-expanded="true" aria-label="{{ __('portal.shell.collapse_sidebar') }}" data-collapse-label="{{ __('portal.shell.collapse_sidebar') }}" data-expand-label="{{ __('portal.shell.expand_sidebar') }}"><i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i></button>
        <div class="min-w-0">
            <div class="adm-header-title">{{ $pageTitle }}</div>
            <nav aria-label="{{ __('portal.shell.breadcrumb_portal') }}"><ol class="adm-breadcrumbs">
                <li><a href="{{ auth()->user()->portalHome() }}">{{ __('portal.shell.breadcrumb_portal') }}</a></li>
                <li aria-hidden="true"><i class="bi bi-chevron-right"></i></li>
                @if($sectionUrl && request()->url() !== $sectionUrl)<li><a href="{{ $sectionUrl }}">{{ $sectionTitle }}</a></li><li aria-hidden="true"><i class="bi bi-chevron-right"></i></li><li aria-current="page">{{ $pageTitle }}</li>
                @else<li aria-current="page">{{ $sectionTitle }}</li>@endif
            </ol></nav>
        </div>
    </div>
    <div class="adm-header-actions">
        @include('layouts.partials.notifications')
        <span class="adm-header-clock" title="{{ __('portal.shell.kyiv_time') }}">{{ \App\Modules\Shared\Support\PortalTime::now()->format('d.m.Y H:i') }} · {{ __('portal.shell.kyiv_time') }}</span>
        <div class="dropdown">
            <button class="adm-theme-switch" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('portal.shell.theme_choice') }}" title="{{ __('portal.shell.theme_choice') }}"><i class="bi bi-circle-half" data-theme-icon aria-hidden="true"></i></button>
            <div class="dropdown-menu dropdown-menu-end adm-menu" aria-label="{{ __('portal.shell.theme_choice') }}">
                @foreach(['light'=>'sun','dark'=>'moon-stars','system'=>'display'] as $mode=>$icon)
                <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-theme-option="{{ $mode }}" aria-pressed="false"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ __('portal.shell.theme_'.$mode) }}<i class="bi bi-check2 ms-auto" data-theme-check hidden aria-hidden="true"></i></button>
                @endforeach
            </div>
        </div>
        @include('layouts.partials.user-menu')
    </div>
</header>
