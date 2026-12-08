@extends('layouts.portal')
@section('page_title', __('portal.hosting_account_new'))
@section('content')
<div class="adm-ui access-ui">
<x-ui.page-header :title="__('portal.hosting_account_new')" subtitle="Заповніть основні дані та перевірте пов’язані записи.">
<x-slot:actions>@can('hosting-accounts.read')<x-ui.button variant="outline" :href="route('portal.hosting-accounts.index')" icon="arrow-left">До списку</x-ui.button>@endcan
</x-slot:actions></x-ui.page-header>
<x-ui.validation-summary />
<div class="access-form-layout">
@can('hosting-accounts.write')
<form id="access-edit-form" data-ui-form method="POST" action="{{ route('portal.hosting-accounts.store') }}">
@csrf
@include('portal.hosting-accounts.fields')
@can('hosting-accounts.write')<div class="access-form-actions"><button class="btn btn-primary">{{ __('portal.save') }}</button><a class="btn btn-outline-secondary" href="{{ route('portal.hosting-accounts.index') }}">До списку</a></div>@endcan
</form>
@endcan
</div>
</div>
@endsection
