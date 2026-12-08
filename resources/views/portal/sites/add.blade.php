@extends('layouts.portal')
@section('page_title', __('portal.site_new'))
@section('content')
<div class="adm-ui sites-ui">
    <x-ui.page-header :title="__('portal.site_new')" :subtitle="__('portal.site_create_hint')">
        <x-slot:actions>@can('sites.read')<x-ui.button :href="route('portal.sites.index')" variant="outline" icon="arrow-left">{{ __('portal.sites_list') }}</x-ui.button>@endcan</x-slot:actions>
    </x-ui.page-header>
    <div class="sites-form-layout">
        <x-ui.validation-summary />
        @can('sites.write')<form method="POST" action="{{ route('portal.sites.store') }}" data-ui-form>
            @csrf
            @include('portal.sites.form-fields')
            <div class="sites-form-actions"> <x-ui.button type="submit" variant="primary" icon="check2">{{ __('portal.save') }}</x-ui.button><x-ui.button :href="route('portal.sites.index')" variant="outline">До списку сайтів</x-ui.button></div>
        </form>@endcan
    </div>
</div>
@endsection
