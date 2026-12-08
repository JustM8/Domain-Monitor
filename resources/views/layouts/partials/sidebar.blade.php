<aside id="portal-navigation" class="portal-sidebar" tabindex="-1" aria-label="{{ __('portal.shell.breadcrumb_portal') }}">
    <div class="d-flex align-items-center justify-content-between gap-2 mb-4">
        <a class="adm-brand" href="{{ auth()->user()->portalHome() }}" aria-label="{{ __('portal.shell.brand') }}">
            <span class="adm-brand-mark" aria-hidden="true">A</span><span class="adm-brand-text">{{ __('portal.shell.brand') }}</span>
        </a>
        <button class="adm-nav-close" type="button" aria-label="{{ __('portal.shell.close_menu') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>
    <nav class="nav flex-column" aria-label="{{ __('portal.shell.breadcrumb_portal') }}">
        @canany(["dashboard.read","monitoring.read"])
        <div class="portal-section-label">{{ __('portal.shell.overview') }}</div>
        @endcanany
        @can('dashboard.read')
        <a class="nav-link {{ request()->routeIs('portal.dashboard') ? 'active' : '' }}" href="{{ route('portal.dashboard') }}" aria-label="{{ __('portal.shell.dashboard') }}" @if(request()->routeIs('portal.dashboard')) aria-current="page" @endif title="{{ __('portal.shell.dashboard') }}"><i class="bi bi-grid adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.dashboard') }}</span></a>
        @endcan
        @can('monitoring.read')
        <a class="nav-link {{ request()->routeIs('portal.monitoring.*') ? 'active' : '' }}" href="{{ route('portal.monitoring.index') }}" aria-label="{{ __('portal.shell.monitoring') }}" @if(request()->routeIs('portal.monitoring.*')) aria-current="page" @endif title="{{ __('portal.shell.monitoring') }}"><i class="bi bi-activity adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.monitoring') }}</span></a>
        @endcan
        @canany(["sites.read","companies.read","statuses.read"])
        <div class="portal-section-label">{{ __('portal.shell.projects') }}</div>
        @endcanany
        @can('sites.read')
        <a class="nav-link {{ request()->routeIs('portal.sites.*') ? 'active' : '' }}" href="{{ route('portal.sites.index') }}" aria-label="{{ __('portal.shell.sites') }}" @if(request()->routeIs('portal.sites.*')) aria-current="page" @endif title="{{ __('portal.shell.sites') }}"><i class="bi bi-globe2 adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.sites') }}</span></a>
        @endcan
        @can('companies.read')
        <a class="nav-link {{ request()->routeIs('portal.companies.*') ? 'active' : '' }}" href="{{ route('portal.companies.index') }}" aria-label="{{ __('portal.shell.companies') }}" @if(request()->routeIs('portal.companies.*')) aria-current="page" @endif title="{{ __('portal.shell.companies') }}"><i class="bi bi-buildings adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.companies') }}</span></a>
        @endcan
        @can('statuses.read')
        <a class="nav-link {{ request()->routeIs('portal.statuses.*') ? 'active' : '' }}" href="{{ route('portal.statuses.index') }}" aria-label="{{ __('portal.shell.statuses') }}" @if(request()->routeIs('portal.statuses.*')) aria-current="page" @endif title="{{ __('portal.shell.statuses') }}"><i class="bi bi-tags adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.statuses') }}</span></a>
        @endcan
        @canany(["ftp.read","hosting.read","hosting-accounts.read"])
        <div class="portal-section-label">{{ __('portal.shell.technical_access') }}</div>
        @endcanany
        @can('ftp.read')
        <a class="nav-link {{ request()->routeIs('portal.ftp.*') ? 'active' : '' }}" href="{{ route('portal.ftp.index') }}" aria-label="{{ __('portal.shell.ftp') }}" @if(request()->routeIs('portal.ftp.*')) aria-current="page" @endif title="{{ __('portal.shell.ftp') }}"><i class="bi bi-hdd-network adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.ftp') }}</span></a>
        @endcan
        @can('hosting.read')
        <a class="nav-link {{ request()->routeIs('portal.hosting.*') ? 'active' : '' }}" href="{{ route('portal.hosting.index') }}" aria-label="{{ __('portal.shell.hosting') }}" @if(request()->routeIs('portal.hosting.*')) aria-current="page" @endif title="{{ __('portal.shell.hosting') }}"><i class="bi bi-server adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.hosting') }}</span></a>
        @endcan
        @can('hosting-accounts.read')
        <a class="nav-link {{ request()->routeIs('portal.hosting-accounts.*') ? 'active' : '' }}" href="{{ route('portal.hosting-accounts.index') }}" aria-label="{{ __('portal.shell.hosting_accounts') }}" @if(request()->routeIs('portal.hosting-accounts.*')) aria-current="page" @endif title="{{ __('portal.shell.hosting_accounts') }}"><i class="bi bi-diagram-3 adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.hosting_accounts') }}</span></a>
        @endcan
        @canany(["support.read"])
        <div class="portal-section-label">{{ __('portal.shell.support') }}</div>
        @endcanany
        @can('support.read')
        <a class="nav-link {{ request()->routeIs('portal.support.index', 'portal.support.show', 'portal.support.companies.*') ? 'active' : '' }}" href="{{ route('portal.support.index') }}" aria-label="{{ __('portal.shell.support_tickets') }}" @if(request()->routeIs('portal.support.index', 'portal.support.show', 'portal.support.companies.*')) aria-current="page" @endif title="{{ __('portal.shell.support_tickets') }}"><i class="bi bi-life-preserver adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.support_tickets') }}</span></a>
        @endcan
        @can('support.read')
        <a class="nav-link {{ request()->routeIs('portal.support.analytics') ? 'active' : '' }}" href="{{ route('portal.support.analytics') }}" aria-label="{{ __('portal.shell.support_analytics') }}" @if(request()->routeIs('portal.support.analytics')) aria-current="page" @endif title="{{ __('portal.shell.support_analytics') }}"><i class="bi bi-bar-chart-line adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.support_analytics') }}</span></a>
        @endcan
        @can('support.read')
        <a class="nav-link {{ request()->routeIs('portal.support.clients.*') ? 'active' : '' }}" href="{{ route('portal.support.clients.index') }}" aria-label="{{ __('portal.shell.support_clients') }}" @if(request()->routeIs('portal.support.clients.*')) aria-current="page" @endif title="{{ __('portal.shell.support_clients') }}"><i class="bi bi-people adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.support_clients') }}</span></a>
        @endcan
        @can('support.read')
        <a class="nav-link {{ request()->routeIs('portal.support.settings') ? 'active' : '' }}" href="{{ route('portal.support.settings') }}" aria-label="{{ __('portal.shell.support_settings') }}" @if(request()->routeIs('portal.support.settings')) aria-current="page" @endif title="{{ __('portal.shell.support_settings') }}"><i class="bi bi-gear adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.support_settings') }}</span></a>
        @endcan
        @canany(["users.read","activity.read","trash.read"])
        <div class="portal-section-label">{{ __('portal.shell.administration') }}</div>
        @endcanany
        @can('users.read')
        <a class="nav-link {{ request()->routeIs('portal.users.*') ? 'active' : '' }}" href="{{ route('portal.users.index') }}" aria-label="{{ __('portal.shell.users') }}" @if(request()->routeIs('portal.users.*')) aria-current="page" @endif title="{{ __('portal.shell.users') }}"><i class="bi bi-people adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.users') }}</span></a>
        @endcan
        @can('activity.read')
        <a class="nav-link {{ request()->routeIs('portal.activity.*') ? 'active' : '' }}" href="{{ route('portal.activity.index') }}" aria-label="{{ __('portal.shell.activity') }}" @if(request()->routeIs('portal.activity.*')) aria-current="page" @endif title="{{ __('portal.shell.activity') }}"><i class="bi bi-journal-text adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.activity') }}</span></a>
        @endcan
        @can('trash.read')
        <a class="nav-link {{ request()->routeIs('portal.trash.*') ? 'active' : '' }}" href="{{ route('portal.trash.index') }}" aria-label="{{ __('portal.shell.trash') }}" @if(request()->routeIs('portal.trash.*')) aria-current="page" @endif title="{{ __('portal.shell.trash') }}"><i class="bi bi-trash3 adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.trash') }}</span></a>
        @endcan
        <div class="portal-section-label">{{ __('portal.shell.personal') }}</div>
        <a class="nav-link {{ request()->routeIs('portal.profile.*') ? 'active' : '' }}" href="{{ route('portal.profile.edit') }}" aria-label="{{ __('portal.shell.profile') }}" @if(request()->routeIs('portal.profile.*')) aria-current="page" @endif title="{{ __('portal.shell.profile') }}"><i class="bi bi-person-circle adm-nav-icon" aria-hidden="true"></i><span class="adm-nav-label">{{ __('portal.shell.profile') }}</span></a>
    </nav>
</aside>
