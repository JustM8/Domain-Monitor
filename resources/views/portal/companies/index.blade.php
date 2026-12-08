@extends('layouts.portal')

@section('content')
<div class="portal-card p-4">
    <div class="d-flex align-items-center justify-content-between gap-3 mb-3 portal-list-toolbar">
        <div>
            <h2 class="h5 mb-1">{{ __('portal.companies') }}</h2>
            <div class="portal-soft small">{{ $companies->total() }}</div>
        </div>
        <div class="d-flex gap-2 flex-wrap portal-list-toolbar-actions">
            <form method="GET" class="d-flex gap-2 portal-list-search">
                <input name="search" class="form-control" placeholder="{{ __('portal.search') }}" value="{{ $search ?? request('search') }}">
                <button class="btn btn-outline-secondary">{{ __('portal.find') }}</button>
            </form>
            @can('companies.write')<a class="btn btn-primary" href="{{ route('portal.companies.add') }}">{{ __('portal.company_new') }}</a>@endcan
        </div>
    </div>

    @can('companies.assign')
    <details class="portal-surface p-3 mb-3">
        <summary class="fw-semibold">Кількість компаній за співробітником</summary>
        <ul class="list-unstyled mt-3 mb-0">
            @forelse($supportManagerCounts as $manager)
                <li>{{ $manager->displayName() }}: {{ $manager->companies_count }}</li>
            @empty
                <li>{{ __('portal.empty') }}</li>
            @endforelse
        </ul>
    </details>
    @endcan

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
            <tr>
                <th>{{ __('portal.name') }}</th>
                @can('companies.assign')<th>Відповідальні за напрямками</th>@endcan
                <th>{{ __('portal.sites') }}</th>
                <th>{{ __('portal.ftp') }}</th>
                <th>{{ __('portal.hosting_accounts') }}</th>
                <th>{{ __('portal.contact') }}</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($companies as $company)
                <tr>
                    <td>{{ $company->name }}</td>
                    @can('companies.assign')
                    <td>
                        <div class="vstack gap-1 small">
                            @forelse($company->supportUsers->groupBy('pivot.support_topic_id') as $topicId => $users)
                                <div>
                                    <span class="portal-soft">{{ $assignmentTopics->get($topicId)?->displayLabel() ?? 'Напрям недоступний' }}@if(! $assignmentTopics->get($topicId)?->is_active) (неактивний)@endif:</span>
                                    {{ $users->map(fn ($user) => $user->displayName())->implode(', ') }}
                                </div>
                            @empty
                                <span class="portal-soft">Не призначено</span>
                            @endforelse
                        </div>
                    </td>
                    @endcan
                    <td>{{ $company->sites_count }}</td>
                    <td>{{ $company->ftp_accounts_count }}</td>
                    <td>{{ $company->hosting_accounts_count }}</td>
                    <td>{{ $company->contact ?? __('portal.empty') }}</td>
                    <td class="text-end">
                        <div class="d-flex justify-content-end gap-2">
                            @can('companies.read')<a class="btn btn-sm btn-outline-primary" href="{{ route('portal.companies.edit', $company) }}">{{ __('portal.edit') }}</a>@endcan
                            @can('companies.delete')<form method="POST" action="{{ route('portal.companies.destroy', $company) }}" data-delete-confirm data-delete-subject="{{ $company->name }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">{{ __('portal.delete') }}</button>
                            </form>@endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ auth()->user()->canPortal('companies.assign') ? 7 : 6 }}" class="text-muted">{{ __('portal.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    {{ $companies->links() }}
</div>
@endsection
