@extends('layouts.portal')

@section('page_title', __('portal.sites_list'))
@section('content')
<div class="adm-ui sites-ui">
<div class="portal-card p-4 mb-3">
    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">
        <div>
            <h1 class="h4 mb-1">{{ __('portal.sites_list') }}</h1>
            <div class="portal-soft small">{{ __('portal.sites_list_hint') }}</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @can('sites.write')<a class="btn btn-primary" href="{{ route('portal.sites.add') }}">
                <i class="bi bi-plus-circle me-1"></i>{{ __('portal.add_site') }}
            </a>@endcan
            @can('trash.read')<a class="btn btn-outline-secondary" href="{{ route('portal.trash.index') }}">
                <i class="bi bi-trash3 me-1"></i>{{ __('portal.trash') }}
            </a>@endcan
        </div>
    </div>
</div>

<div class="portal-card p-4 mb-3">
    <form method="GET" class="sites-filters">
        <div class="sites-search">
            <label class="form-label" for="sites-search">{{ __('portal.search') }}</label>
            <input id="sites-search" type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('portal.search') }}">
        </div>
        <details class="sites-filter-details" open data-sites-filters><summary>Фільтри @if(request()->filled('status_id') || request()->filled('company_id') || request()->filled('site_type') || request()->filled('environment') || request()->filled('display_mode'))<span class="badge text-bg-primary">Активні</span>@endif</summary>
        <div class="sites-filter-grid">        <div>
            <label class="form-label" for="sites-filter-status_id">{{ __('portal.status') }}</label><select id="sites-filter-status_id" name="status_id" class="form-select">
                <option value="">{{ __('portal.status') }}</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->id }}" @selected(request('status_id') == $status->id)>{{ __($status->name) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="sites-filter-company_id">{{ __('portal.company') }}</label><select id="sites-filter-company_id" name="company_id" class="form-select">
                <option value="">{{ __('portal.company') }}</option>
                @foreach($companies as $company)
                    <option value="{{ $company->id }}" @selected(request('company_id') == $company->id)>{{ $company->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="sites-filter-site_type">{{ __('portal.site_product_type') }}</label><select id="sites-filter-site_type" name="site_type" class="form-select">
                <option value="">{{ __('portal.site_product_type') }}</option>
                @foreach($siteTypeOptions as $value => $label)
                    <option value="{{ $value }}" @selected(request('site_type') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="sites-filter-environment">{{ __('portal.environment') }}</label><select id="sites-filter-environment" name="environment" class="form-select">
                <option value="">{{ __('portal.environment') }}</option>
                @foreach($environmentOptions as $value => $label)
                    <option value="{{ $value }}" @selected(request('environment') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="form-label" for="sites-filter-display_mode">Відображення</label><select id="sites-filter-display_mode" name="display_mode" class="form-select"><option value="">Усі</option><option value="standalone" @selected(request('display_mode') === 'standalone')>Окремий сайт</option><option value="iframe" @selected(request('display_mode') === 'iframe')>iframe</option></select></div>
        </div></details>
        <div class="sites-filter-actions">
            <button class="btn btn-primary">{{ __('portal.find') }}</button>
            <a class="btn btn-outline-secondary" href="{{ route('portal.sites.index') }}">Скинути</a>
        </div>
    </form>
</div>

<div class="portal-card p-4">
    <x-ui.table :caption="__('portal.sites_list')" scroll-navigation region-id="sites-table-region" table-class="" class="table align-middle sites-list">
        <x-slot:head>
            <tr>
                <th scope="col">{{ __('portal.site_name') }}</th>
                <th scope="col">{{ __('portal.site_product_type') }}</th>
                <th scope="col">{{ __('portal.environment') }}</th>
                <th scope="col">{{ __('portal.status') }}</th>
                <th scope="col">{{ __('portal.company') }}</th>
                <th scope="col">Дії</th>
            </tr>
        </x-slot:head>
            @forelse($sites as $site)
                <tr>
                    <td data-label="Сайт">
                        <div class="fw-semibold">{{ $site->name }}</div>
                        <div class="portal-soft small sites-list-url">{{ $site->url }}</div>
                    </td>
                    <td data-label="Тип">{{ $site->siteTypeLabel() }} @if($site->display_mode === 'iframe')<span class="badge text-bg-light">iframe</span>@endif</td>
                    <td data-label="Середовище">{{ $site->environmentLabel() }}</td>
                    <td data-label="Статуси">
                        <div class="d-flex flex-column gap-2">
                            @if($site->status)
                                <x-ui.business-status :color="$site->status->color" class="align-self-start">
                                    {{ __($site->status->name) }}
                                </x-ui.business-status>
                            @endif
                            <span class="badge rounded-pill text-bg-{{ $site->is_active ? 'success' : 'danger' }} align-self-start">
                                Бажаний: {{ $site->is_active ? __('portal.active') : __('portal.disabled') }}
                            </span>
                        </div>
                    </td>
                    <td data-label="Компанія">{{ $site->company?->name ?? __('portal.empty') }}</td>
                    <td data-label="Дії">
                        <div class="sites-row-actions">
                            @can('sites.read')<a class="btn btn-sm btn-primary" href="{{ route('portal.sites.show', $site) }}">{{ __('portal.details') }}</a>@endcan
                            <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="{{ $site->url }}">
                                <i class="bi bi-box-arrow-up-right me-1"></i>{{ __('portal.open') }}
                            </a>
                            @can('sites.read')<form data-ui-form method="POST" action="{{ route('portal.sites.check', $site) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary" aria-label="Перевірити HTTP: {{ $site->name }}">
                                    <i class="bi bi-shield-check me-1"></i>HTTP
                                </button>
                            </form>@endcan
                            
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state title="Сайтів за цим вибором немає" description="Змініть пошук або скиньте фільтри." /></td></tr>
            @endforelse
    </x-ui.table>
    {{ $sites->links() }}
</div>
</div>
@endsection
