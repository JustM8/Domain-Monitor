@extends('layouts.portal')
@section('page_title', __('portal.hosting_list'))
@section('content')
<div class="adm-ui access-ui">
    <x-ui.page-header :title="__('portal.hosting_list')" subtitle="Провайдери, панелі керування та кількість акаунтів.">
        <x-slot:actions>@can('hosting.write')<x-ui.button :href="route('portal.hosting.add')" icon="plus-circle">{{ __('portal.hosting_new') }}</x-ui.button>@endcan</x-slot:actions>
    </x-ui.page-header>
    <div class="portal-card access-search-card">
        <form method="GET" class="access-search">
            <div><label for="hosting-search">{{ __('portal.search') }}</label><input id="hosting-search" type="search" name="search" class="form-control" value="{{ $search ?? request('search') }}" placeholder="{{ __('portal.search') }}"></div>
            <button class="btn btn-primary">{{ __('portal.find') }}</button><a class="btn btn-outline-secondary" href="{{ route('portal.hosting.index') }}">Скинути</a>
        </form>
    </div>
    <div class="portal-card access-list-card">
    <x-ui.table :caption="__('portal.hosting_list')" scroll-navigation region-id="hosting-table" table-class="" class="table align-middle access-list access-list--hosting">
            <x-slot:head>
            <tr>
                <th scope="col">{{ __('portal.name') }}</th>
                <th scope="col">{{ __('portal.provider') }}</th>
                <th scope="col">{{ __('portal.panel_url') }}</th>
                <th scope="col">{{ __('portal.accounts') }}</th>
                <th scope="col">Дії</th>
            </tr>
            </x-slot:head>
            
            @forelse($hostings as $hosting)
                <tr>
                    <td data-label="Назва">{{ $hosting->name }}</td>
                    <td data-label="Провайдер">{{ $hosting->provider ?? __('portal.empty') }}</td>
                    <td data-label="Панель керування">@if($hosting->panel_url)<a href="{{ $hosting->panel_url }}" target="_blank" rel="noopener">{{ $hosting->panel_url }}</a>@else{{ __('portal.empty') }}@endif</td>
                    <td data-label="Акаунти">{{ $hosting->accounts_count }}</td>
                    <td data-label="Дії" class="text-end">
                        <div class="access-row-actions">
                            @can('hosting.read')<a class="btn btn-sm btn-outline-primary" href="{{ route('portal.hosting.edit', $hosting) }}">{{ auth()->user()->canPortal('hosting.write') ? __('portal.edit') : 'Перегляд' }}</a>@endcan
                            @can('hosting.delete')<form method="POST" action="{{ route('portal.hosting.destroy', $hosting) }}" data-delete-confirm data-delete-subject="{{ $hosting->name }}">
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


    {{ $hostings->links() }}
    </div>
</div>
@endsection
