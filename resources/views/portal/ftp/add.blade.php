@extends('layouts.portal')
@section('page_title', __('portal.ftp_new'))
@section('content')
<div class="adm-ui access-ui">
<x-ui.page-header :title="__('portal.ftp_new')" subtitle="Заповніть основні дані та перевірте пов’язані записи.">
<x-slot:actions>@can('ftp.read')<x-ui.button variant="outline" :href="route('portal.ftp.index')" icon="arrow-left">До списку</x-ui.button>@endcan
</x-slot:actions></x-ui.page-header>
<x-ui.validation-summary />
<div class="access-form-layout">
@can('ftp.write')
<form id="access-edit-form" data-ui-form method="POST" action="{{ route('portal.ftp.store') }}">
@csrf
@include('portal.ftp.fields')
@can('ftp.write')<div class="access-form-actions"><button class="btn btn-primary">{{ __('portal.save') }}</button><a class="btn btn-outline-secondary" href="{{ route('portal.ftp.index') }}">До списку</a></div>@endcan
</form>
@endcan
</div>
</div>
@endsection
