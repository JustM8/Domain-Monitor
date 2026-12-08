<div class="dropdown">
    <button class="adm-user-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('portal.shell.user_menu') }}"><span class="adm-user-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->displayName(), 0, 1)) }}</span><span class="adm-user-name">{{ auth()->user()->displayName() }}</span><i class="bi bi-chevron-down" aria-hidden="true"></i></button>
    <div class="dropdown-menu dropdown-menu-end adm-menu">
        <div class="px-3 py-2"><div class="fw-semibold">{{ auth()->user()->displayName() }}</div><div class="small portal-soft text-break">{{ auth()->user()->email }}</div></div>
        <div class="dropdown-divider"></div>
        <a class="dropdown-item" href="{{ route('portal.profile.edit') }}"><i class="bi bi-person-circle me-2" aria-hidden="true"></i>{{ __('portal.shell.profile') }}</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>{{ __('portal.shell.logout') }}</button></form>
    </div>
</div>
