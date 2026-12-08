@can('activity.read')
<div class="dropdown">
    <button class="adm-header-icon" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('portal.shell.latest_events') }}" title="{{ __('portal.shell.latest_events') }}"><i class="bi bi-bell" aria-hidden="true"></i>@if($notificationItems->isNotEmpty())<span class="adm-event-count">{{ $notificationItems->count() }}</span>@endif</button>
    <div class="dropdown-menu dropdown-menu-end adm-menu">
        <div class="px-2 py-2"><strong>{{ __('portal.shell.latest_events') }}</strong><p class="small mb-0 portal-soft">{{ __('portal.shell.latest_events_hint') }}</p></div>
        @forelse($notificationItems as $item)
            <div class="adm-event-item"><div class="small fw-semibold">{{ $item['title'] }}</div><div class="small portal-soft">{{ $item['subtitle'] }}</div></div>
        @empty
            <p class="small px-2 py-2 mb-0">{{ __('portal.shell.no_events') }}</p>
        @endforelse
        <div class="dropdown-divider"></div>
        <a class="dropdown-item" href="{{ route('portal.activity.index') }}">{{ __('portal.shell.activity') }}</a>
    </div>
</div>
@endcan
