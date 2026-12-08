@extends('layouts.portal')
@section('page_title', __('portal.hosting_list'))
@section('content')
<div class="adm-ui access-ui">
<x-ui.page-header :title="(auth()->user()->canPortal('hosting.write') ? __('portal.edit') : 'Перегляд').': '.$hosting->name" subtitle="Дані провайдера та панелі керування.">
<x-slot:actions>@can('hosting.read')<x-ui.button variant="outline" :href="route('portal.hosting.index')" icon="arrow-left">До списку</x-ui.button>@endcan
</x-slot:actions></x-ui.page-header>
<x-ui.validation-summary />
<div class="access-form-layout access-form-layout--short">
@cannot('hosting.write')<p class="alert alert-info">Перегляд без редагування. Ваші права не дозволяють зберігати зміни.</p>@endcannot
<form id="access-edit-form" data-ui-form method="POST" action="{{ route('portal.hosting.update', $hosting) }}">
@csrf
@method('PUT')
@include('portal.hosting.fields')
@can('hosting.write')<div class="access-form-actions"><button class="btn btn-primary">{{ __('portal.save') }}</button><a class="btn btn-outline-secondary" href="{{ route('portal.hosting.index') }}">До списку</a></div>@endcan
</form>
</div>
</div>
@endsection
