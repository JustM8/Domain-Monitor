@extends('layouts.portal')
@section('page_title', __('portal.hosting_accounts'))
@section('content')
<div class="adm-ui access-ui">
    <x-ui.page-header :title="__('portal.hosting_accounts')" subtitle="Акаунти, їхні хостинги та пов’язані сайти.">
        <x-slot:actions>@can('hosting-accounts.write')<x-ui.button :href="route('portal.hosting-accounts.add')" icon="plus-circle">{{ __('portal.hosting_account_new') }}</x-ui.button>@endcan</x-slot:actions>
    </x-ui.page-header>
    <div class="portal-card access-search-card">
        <form method="GET" class="access-search">
            <div><label for="hosting-accounts-search">{{ __('portal.search') }}</label><input id="hosting-accounts-search" type="search" name="search" class="form-control" value="{{ $search ?? request('search') }}" placeholder="{{ __('portal.search') }}"></div>
            <button class="btn btn-primary">{{ __('portal.find') }}</button><a class="btn btn-outline-secondary" href="{{ route('portal.hosting-accounts.index') }}">Скинути</a>
        </form>
    </div>
    <div class="portal-card access-list-card">
    <x-ui.table :caption="__('portal.hosting_accounts')" scroll-navigation region-id="hosting-accounts-table" table-class="" class="table align-middle access-list access-list--hosting-accounts">
            <x-slot:head>
            <tr>
                <th scope="col">{{ __('portal.company') }}</th>
                <th scope="col">{{ __('portal.name') }}</th>
                <th scope="col">{{ __('portal.hosting') }}</th>
                <th scope="col">{{ __('portal.site') }}</th>
                <th scope="col">{{ __('portal.login_label') }}</th>
                <th scope="col">Дії</th>
            </tr>
            </x-slot:head>
            
            @forelse($accounts as $account)
                <tr>
                    <td data-label="Компанія">{{ $account->company?->name ?? __('portal.empty') }}</td>
                    <td data-label="Акаунт">{{ $account->title }}</td>
                    <td data-label="Хостинг">{{ $account->hosting?->name ?? __('portal.empty') }}</td>
                    <td data-label="Сайти">
                        <div class="d-flex flex-wrap gap-1">
                            @forelse($account->sites->take(3) as $site)
                                <span class="badge text-bg-light border">{{ $site->name }}</span>
                            @empty
                                <span class="portal-soft">{{ __('portal.empty') }}</span>
                            @endforelse
                            @if($account->sites->count() > 3)<span class="badge text-bg-light border">+{{ $account->sites->count() - 3 }}</span>@endif
                        </div>
                    </td>
                    <td data-label="Логін">{{ $account->login }}</td>
                    <td data-label="Дії" class="text-end">
                        <div class="access-row-actions">
                            @can('hosting-accounts.read')<a class="btn btn-sm btn-outline-primary" href="{{ route('portal.hosting-accounts.edit', $account) }}">{{ auth()->user()->canPortal('hosting-accounts.write') ? __('portal.edit') : 'Перегляд' }}</a>@endcan
                            @can('hosting-accounts.delete')<form method="POST" action="{{ route('portal.hosting-accounts.destroy', $account) }}" data-delete-confirm data-delete-subject="{{ $account->title }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">{{ __('portal.delete') }}</button>
                            </form>@endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-ui.empty-state title="Записів за цим вибором немає" description="Змініть пошуковий запит або скиньте пошук." /></td></tr>
            @endforelse
            
    </x-ui.table>


    {{ $accounts->links() }}
    </div>
</div>
@endsection
