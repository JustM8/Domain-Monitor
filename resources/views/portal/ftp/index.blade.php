@extends('layouts.portal')
@section('page_title', __('portal.ftp_list'))
@section('content')
<div class="adm-ui access-ui">
    <x-ui.page-header :title="__('portal.ftp_list')" subtitle="FTP-підключення, пов’язані сайти та експорт FileZilla.">
        <x-slot:actions>@can('ftp.write')<x-ui.button :href="route('portal.ftp.add')" icon="plus-circle">{{ __('portal.ftp_new') }}</x-ui.button>@endcan</x-slot:actions>
    </x-ui.page-header>
    <div class="portal-card access-search-card">
        <form method="GET" class="access-search">
            <div><label for="ftp-search">{{ __('portal.search') }}</label><input id="ftp-search" type="search" name="search" class="form-control" value="{{ $search ?? request('search') }}" placeholder="{{ __('portal.search') }}"></div>
            <button class="btn btn-primary">{{ __('portal.find') }}</button><a class="btn btn-outline-secondary" href="{{ route('portal.ftp.index') }}">Скинути</a>
        </form>
    </div>
    <div class="portal-card access-list-card">
    <x-ui.table :caption="__('portal.ftp_list')" scroll-navigation region-id="ftp-table" table-class="" class="table align-middle access-list access-list--ftp">
            <x-slot:head>
            <tr>
                <th scope="col">{{ __('portal.company') }}</th>
                <th scope="col">{{ __('portal.site') }}</th>
                <th scope="col">{{ __('portal.host') }}</th>
                <th scope="col">{{ __('portal.login_label') }}</th>
                <th scope="col">Дії</th>
            </tr>
            </x-slot:head>
            
            @forelse($accounts as $account)
                <tr>
                    <td data-label="Компанія">{{ $account->company?->name ?? __('portal.empty') }}</td>
                    <td data-label="Сайти">
                        <div class="d-flex flex-wrap gap-1">
                            @php
                                $linkedSites = $account->sites->take(3);
                                $remainingSites = max(0, $account->sites->count() - $linkedSites->count());
                            @endphp
                            @forelse($linkedSites as $site)
                                <span class="badge text-bg-light border">{{ $site->name }}</span>
                            @empty
                                <span class="portal-soft">{{ __('portal.empty') }}</span>
                            @endforelse
                            @if($remainingSites > 0)
                                <span class="badge text-bg-light border">+{{ $remainingSites }}</span>
                            @endif
                        </div>
                    </td>
                    <td data-label="Host / Port">{{ $account->host }}:{{ $account->port }}</td>
                    <td data-label="Логін">{{ $account->login }}</td>
                    <td data-label="Дії" class="text-end">
                        <div class="access-row-actions">
                            @can('ftp.read')<a class="btn btn-sm btn-outline-primary" href="{{ route('portal.ftp.edit', $account) }}">{{ auth()->user()->canPortal('ftp.write') ? __('portal.edit') : 'Перегляд' }}</a>@endcan
                            @can('ftp.read')<a class="btn btn-sm btn-outline-secondary" href="{{ route('portal.ftp.filezilla', $account) }}">
                                {{ __('portal.filezilla_export') }}
                            </a>@endcan
                            @can('ftp.delete')<form method="POST" action="{{ route('portal.ftp.destroy', $account) }}" data-delete-confirm data-delete-subject="{{ $account->company?->name ?? $account->host }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">{{ __('portal.delete') }}</button>
                            </form>@endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-ui.empty-state title="Записів за цим вибором немає" description="Змініть пошуковий запит або скиньте пошук." /></td></tr>
            @endforelse
            
    </x-ui.table>


    {{ $accounts->links() }}
    </div>
</div>
@endsection
