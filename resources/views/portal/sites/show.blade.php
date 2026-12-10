@extends('layouts.portal')

@section('page_title', 'Картка сайту')
@section('content')
<div class="adm-ui sites-ui">
<x-ui.validation-summary />
@include('portal.monitoring.manual-report')
@php
    $remoteControlEnabled = (bool) $site->remote_control_enabled;
    $syncStatus = $site->last_sync_status ?? 'unknown';
    $syncBadge = match ($syncStatus) {
        'active' => 'success',
        'disabled' => 'warning',
        'failed' => 'danger',
        default => 'secondary',
    };
@endphp
<div class="portal-card p-4 mb-3">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div class="portal-site-heading">
            <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                <h1 class="h4 mb-0">{{ $site->name }}</h1>
                <span class="badge rounded-pill text-bg-{{ $site->is_active ? 'success' : 'danger' }}">
                    Бажаний стан: {{ $site->is_active ? __('portal.active') : __('portal.disabled') }}
                </span>
                @if($site->status)
                    <x-ui.business-status :color="$site->status->color">
                        {{ __($site->status->name) }}
                    </x-ui.business-status>
                @endif
            </div>
            <div class="portal-soft portal-site-url">{{ $site->url }}</div>
        </div>
        <div class="sites-header-actions">
            <a class="btn btn-outline-secondary" href="{{ route('portal.sites.index') }}">До списку</a>
            <a class="btn btn-outline-secondary" target="_blank" rel="noopener" href="{{ $site->url }}">
                <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('portal.open') }}
            </a>
            @can('sites.read')<form data-ui-form method="POST" action="{{ route('portal.sites.check', $site) }}">
                @csrf
                <button class="btn btn-outline-primary">
                    <i class="bi bi-shield-check me-1"></i>Перевірити HTTP
                </button>
            </form>@endcan
            @can('sites.write')<button class="btn btn-outline-primary" type="button" data-edit-toggle data-site-edit-entry aria-controls="site-edit-panel" aria-expanded="false">
                <i class="bi bi-pencil-square me-1"></i><span data-site-edit-copy>{{ __('portal.edit') }}</span>
            </button>@endcan
        </div>
    </div>
</div>

<section class="sites-form-layout mb-4" id="site-edit-panel" data-edit-panel @cannot('sites.write') hidden @endcannot data-sites-edit-open="{{ auth()->user()->canPortal('sites.write') && $errors->hasAny(['name','url','site_type','environment','admin_url','admin_login','admin_password','status_id','company_id','repo_url','branch','cms','version','note','remote_control_enabled','display_mode','embed_origins_text','embed_origins_text.*','monitoring_enabled']) ? '1' : '0' }}">
    <div class="sites-edit-heading"><h2 class="h5 mb-0">{{ __('portal.edit_mode') }}</h2>@can('sites.write')<button class="btn btn-outline-secondary" type="button" data-edit-toggle aria-controls="site-edit-panel">Скасувати редагування</button>@endcan</div>
    <form method="POST" action="{{ route('portal.sites.update', $site) }}" data-ui-form>
        @csrf
        @method('PUT')
        @include('portal.sites.form-fields')
        <div class="sites-form-actions">@can('sites.write')<x-ui.button type="submit" variant="primary" icon="check2">{{ __('portal.save') }}</x-ui.button><x-ui.button variant="outline" data-edit-toggle aria-controls="site-edit-panel">Скасувати редагування</x-ui.button>@endcan</div>
    </form>
</section>
<div data-sites-read-content>
<div class="sites-overview"><aside class="portal-card sites-control-panel"><h2 class="h5">Керування сайтом</h2><p class="portal-soft small">Бажаний стан і підтвердження дочірнього сайту. Результати Monitoring відображаються окремо.</p>            <div class="mt-3">
                <div class="small mb-2">
                    Команда №{{ $site->control_version }}: {{ $site->is_active ? 'увімкнути' : 'вимкнути' }}.
                    Підтверджено: {{ match ($site->confirmed_state) { 'active' => 'увімкнено', 'disabled' => 'вимкнено', default => 'немає підтвердження' } }} / №{{ $site->confirmed_control_version ?? '—' }}.
                    @if($site->confirmed_control_version !== $site->control_version)
                        <span class="text-warning-emphasis">Поточну команду ще не підтверджено.</span>
                    @endif
                </div>
                <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-1">
                    <div class="portal-soft small">{{ __('portal.remote_control') }}</div>
                    <span class="badge text-bg-{{ $remoteControlEnabled ? 'success' : 'secondary' }}">
                        {{ $remoteControlEnabled ? __('portal.remote_control_enabled') : __('portal.remote_control_disabled') }}
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if($remoteControlEnabled)
                        <span class="badge text-bg-{{ $syncBadge }}">
                            {{ __('portal.sync_status_' . $syncStatus) }}
                        </span>
                        <span class="small portal-soft">
                            {{ $site->last_synced_at ? $site->last_synced_at->diffForHumans() : __('portal.never') }}
                        </span>
                    @else
                        <span class="small text-muted">{{ __('portal.remote_control_hint') }}</span>
                    @endif
                </div>
                @if($remoteControlEnabled && $site->last_sync_status === 'failed' && $site->last_sync_error)
                    <details class="mt-2">
                        <summary class="small text-danger">{{ __('portal.remote_control_failed') }}</summary>
                        <div class="border rounded p-3 bg-light mt-2">
                            <div class="fw-semibold text-danger mb-2">{{ __('portal.remote_control_failed') }}</div>
                            <div class="small text-body text-break" style="max-height: 180px; overflow: auto; white-space: pre-wrap;">{{ $site->last_sync_error }}</div>
                        </div>
                    </details>
                @endif
            </div>
    @if(!$site->is_active && filled($site->disabled_reason))<div class="sites-disabled-note"><strong>Причина вимкнення</strong><div>{{ $site->disabled_reason }}</div></div>@endif
    <div class="sites-control-actions">            @can('sites.control')<form data-ui-form method="POST" action="{{ route('portal.sites.sync', $site) }}">
                @csrf
                <button class="btn btn-outline-primary" @disabled(! $remoteControlEnabled) title="{{ $remoteControlEnabled ? '' : __('portal.remote_control_disabled_notice') }}">
                    <i class="bi bi-arrow-repeat me-1"></i>{{ __('portal.sync_now') }}
                </button>
            </form>@endcan

            @if(auth()->user()->isAdmin() || auth()->user()->isPm())
                @can('sites.control')<form data-ui-form method="POST" action="{{ route('portal.sites.remote-control', $site) }}">
                    @csrf
                    <button class="btn {{ $remoteControlEnabled ? 'btn-outline-danger' : 'btn-outline-success' }}">
                        <i class="bi bi-toggle-{{ $remoteControlEnabled ? 'on' : 'off' }} me-1"></i>
                        {{ $remoteControlEnabled ? 'Заборонити дистанційні команди' : 'Дозволити дистанційні команди' }}
                    </button>
                </form>@endcan
            @endif
            @if($site->is_active)
                @can('sites.control')<form data-ui-form method="POST" action="{{ route('portal.sites.disable', $site) }}">
                    @csrf
                    <label class="form-label" for="site-disabled-reason">Причина вимкнення / блокування</label><input id="site-disabled-reason" class="form-control" name="disabled_reason" value="{{ old('disabled_reason') }}" placeholder="Причина вимкнення / блокування" maxlength="2000" required>
                    <x-ui.field-error name="disabled_reason" /><button class="btn btn-warning">Вимкнути сайт</button>
                </form>@endcan
            @else
                @can('sites.control')<form data-ui-form method="POST" action="{{ route('portal.sites.enable', $site) }}">
                    @csrf
                    <label class="form-label" for="site-control-reason">Причина відновлення</label><input id="site-control-reason" name="control_reason" value="{{ old('control_reason') }}" class="form-control" placeholder="Причина відновлення" required maxlength="2000">
                    <x-ui.field-error name="control_reason" /><button class="btn btn-success">Увімкнути сайт</button>
                </form>@endcan
            @endif
            @can('sites.delete')<form data-ui-form method="POST" action="{{ route('portal.sites.destroy', $site) }}" data-delete-confirm data-delete-subject="{{ $site->name }}">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger">{{ __('portal.delete') }}</button>
            </form>@endcan
</div></aside><div class="sites-overview-info"><div class="sites-info-grid">
    <div class="sites-info-cell">
        <div class="portal-card p-4 h-100">
            <h2 class="h5 mb-3">{{ __('portal.quick_info') }}</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="portal-soft small">{{ __('portal.company') }}</div>
                    <div class="fw-semibold">{{ $site->company?->name ?? __('portal.empty') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="portal-soft small">Бізнес-статус</div>
                    <div class="fw-semibold">
                        @if($site->status)
                            <x-ui.business-status :color="$site->status->color">{{ __($site->status->name) }}</x-ui.business-status>
                        @else
                            {{ __('portal.empty') }}
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="portal-soft small">{{ __('portal.site_product_type') }}</div>
                    <div class="fw-semibold">{{ $site->siteTypeLabel() }}</div>
                </div>
                <div class="col-md-6">
                    <div class="portal-soft small">{{ __('portal.environment') }}</div>
                    <div class="fw-semibold">{{ $site->environmentLabel() }} · {{ $site->display_mode === 'iframe' ? 'iframe' : 'Окремий сайт' }}</div>
                </div>
                <div class="col-md-6">
                    <div class="portal-soft small">{{ __('portal.cms') }}</div>
                    <div class="fw-semibold">{{ $site->cms ?? __('portal.empty') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="portal-soft small">{{ __('portal.version') }}</div>
                    <div class="fw-semibold">{{ $site->version ?? __('portal.empty') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="portal-soft small">{{ __('portal.repo_url') }}</div>
                    <div class="fw-semibold text-break">{{ $site->repo_url ?? __('portal.empty') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="portal-soft small">{{ __('portal.branch') }}</div>
                    <div class="fw-semibold">{{ $site->branch ?? __('portal.empty') }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="sites-info-cell">
        <div class="portal-card p-4 h-100">
            <h2 class="h5 mb-3">{{ __('portal.access_block') }}</h2>
            @if(auth()->user()->isAdmin() || auth()->user()->isPm())
                <div class="mb-3">
                    <div class="portal-soft small">{{ __('portal.api_token') }}</div>
                    <div class="input-group">
                        <input aria-label="API-токен сайту" id="site-api-token" type="password" class="form-control portal-readonly portal-secret-field" readonly value="{{ $apiToken }}">
                        <button class="btn btn-outline-secondary" type="button" data-secret-toggle="#site-api-token">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button class="btn btn-outline-secondary" type="button" data-secret-copy="#site-api-token">
                            <i class="bi bi-copy"></i> {{ __('portal.copy') }}
                        </button>
                    </div>
                </div>
            @endif
            <div class="mb-3">
                <div class="portal-soft small">{{ __('portal.admin_url') }}</div>
                <div class="fw-semibold">{{ $site->admin_url ?? __('portal.empty') }}</div>
            </div>
                <div class="mb-3">
                    <div class="portal-soft small">{{ __('portal.admin_login') }}</div>
                    <div class="fw-semibold">{{ $site->admin_login ?? __('portal.empty') }}</div>
                </div>
            <div>
                <div class="portal-soft small">{{ __('portal.admin_password') }}</div>
                @if($adminPassword)
                    <div class="input-group">
                        <input aria-label="Пароль адміністратора сайту" id="site-admin-password" type="password" class="form-control portal-readonly portal-secret-field" readonly value="{{ $adminPassword }}">
                        <button class="btn btn-outline-secondary" type="button" data-secret-toggle="#site-admin-password">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button class="btn btn-outline-secondary" type="button" data-secret-copy="#site-admin-password">
                            <i class="bi bi-copy"></i> {{ __('portal.copy') }}
                        </button>
                    </div>
                @else
                    <div class="fw-semibold">{{ __('portal.empty') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
</div></div><div class="row g-3">
    <div class="col-lg-6">
        <div class="portal-card p-4 h-100">
            <h2 class="h5">{{ __('portal.ftp') }}</h2>
            <ul class="list-group list-group-flush">
                @forelse($site->ftpAccounts as $ftp)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between gap-2 flex-wrap">
                            <div>
                                <div class="fw-semibold">{{ $ftp->host }}:{{ $ftp->port }}</div>
                                <div class="portal-soft small">{{ $ftp->login ?? __('portal.empty') }}</div>
                            </div>
                            <div class="text-end">
                                <div class="small portal-soft">
                                    {{ $ftp->company?->name ?? __('portal.empty') }}
                                </div>
                                @if($ftp->requires_ip_access)
                                    <span class="badge text-bg-warning">{{ __('portal.requires_ip_access') }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="mt-2 small">
                            <span class="portal-soft">{{ __('portal.linked_sites') }}:</span>
                            @forelse($ftp->sites as $linkedSite)
                                <span class="badge text-bg-light border">{{ $linkedSite->name }}</span>
                            @empty
                                <span class="portal-soft">{{ __('portal.empty') }}</span>
                            @endforelse
                        </div>
                        <div class="mt-2 d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div class="small text-break">
                                <span class="portal-soft">{{ __('portal.path') }}:</span> {{ $ftp->path ?? __('portal.empty') }}
                            </div>
                            <div class="input-group input-group-sm" style="max-width: 320px;">
                                <input aria-label="Пароль FTP" id="ftp-password-{{ $ftp->id }}" type="password" class="form-control portal-readonly portal-secret-field" readonly value="{{ $ftp->decryptedPassword() ?? '' }}">
                                <button class="btn btn-outline-secondary" type="button" data-secret-toggle="#ftp-password-{{ $ftp->id }}">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-outline-secondary" type="button" data-secret-copy="#ftp-password-{{ $ftp->id }}">
                                    <i class="bi bi-copy"></i> {{ __('portal.copy') }}
                                </button>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="list-group-item portal-soft">{{ __('portal.empty') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="portal-card p-4 h-100">
            <h2 class="h5">{{ __('portal.hosting') }}</h2>
            <ul class="list-group list-group-flush">
                @forelse($site->hostingAccounts as $hosting)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between gap-2 flex-wrap">
                            <div>
                                <div class="fw-semibold">{{ $hosting->title }}</div>
                                <div class="portal-soft small">{{ $hosting->hosting?->name ?? __('portal.empty') }}</div>
                            </div>
                            <div class="text-end portal-soft small">
                                {{ $hosting->company?->name ?? __('portal.empty') }}
                            </div>
                        </div>
                        <div class="mt-2 small">
                            <span class="portal-soft">{{ __('portal.linked_sites') }}:</span>
                            @forelse($hosting->sites as $linkedSite)
                                <span class="badge text-bg-light border">{{ $linkedSite->name }}</span>
                            @empty
                                <span class="portal-soft">{{ __('portal.empty') }}</span>
                            @endforelse
                        </div>
                    </li>
                @empty
                    <li class="list-group-item portal-soft">{{ __('portal.empty') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

<div class="portal-card p-4 mt-3">
    <h2 class="h5 mb-3">{{ __('portal.revisions') }}</h2>
    <x-ui.table caption="Історія змін сайту" scroll-navigation region-id="sites-revisions" table-class="" class="table align-middle sites-history">
            <x-slot:head>
            <tr>
                <th scope="col">{{ __('portal.when') }}</th>
                <th scope="col">{{ __('portal.by_whom') }}</th>
                <th scope="col">{{ __('portal.change_type') }}</th>
            </tr>
            </x-slot:head>
            
            @forelse($site->revisions as $revision)
                <tr>
                    <td>{{ \App\Modules\Shared\Support\PortalTime::display($revision->created_at, 'd.m.Y H:i:s') }}</td>
                    <td>{{ $revision->changedBy?->displayName() ?? __('portal.empty') }}</td>
                    <td>{{ $revision->change_type }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="portal-soft">{{ __('portal.empty') }}</td></tr>
            @endforelse
            
        </x-ui.table>
    
</div>

<div class="portal-card p-4 mt-3">
    <h2 class="h5">Історія команд керування</h2>
    <x-ui.table caption="Історія команд керування" scroll-navigation region-id="sites-control-attempts" table-class="" class="table sites-history"><x-slot:head><tr><th scope="col">Час / виконавець</th><th scope="col">Версія / команда</th><th scope="col">Результат</th></tr></x-slot:head>
    @forelse($controlAttempts as $attempt)
    <tr><td>{{ \App\Modules\Shared\Support\PortalTime::display($attempt->started_at, 'd.m.Y H:i:s') }}<br>{{ $attempt->actor_name ?? 'Система' }}</td>
    <td>№{{ $attempt->version }} · {{ $attempt->desired_state === 'active' ? 'Увімкнути' : 'Вимкнути' }}</td>
    <td>{{ ['pending'=>'Очікує підтвердження','confirmed'=>'Підтверджено','failed'=>'Помилка','stale'=>'Застаріла відповідь','interrupted'=>'Перервано'][$attempt->status] ?? $attempt->status }}<div class="small">{{ $attempt->message }}</div></td></tr>
    @empty<tr><td colspan="3">Спроб ще немає.</td></tr>@endforelse
    </x-ui.table>{{ $controlAttempts->links() }}
</div>

</div>
</div>
@endsection
