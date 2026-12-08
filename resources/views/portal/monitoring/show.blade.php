@extends('layouts.portal')
@inject('settingsReader', 'App\Modules\Monitoring\Services\MonitoringSettings')
@section('content')
<x-ui.scope message-view="portal.monitoring.ui-message">
<div class="monitoring-ui">
    <x-ui.page-header :title="$monitor->name" :subtitle="$monitor->site->name.' · '.__('portal.monitoring.types.'.(in_array($monitor->type, \App\Modules\Monitoring\Services\MonitoringEligibility::TYPES, true) ? $monitor->type : 'archived'))">
        <x-slot:actions><x-ui.button :href="route('portal.monitoring.site', $monitor->site)" variant="secondary" icon="arrow-left">{{ __('portal.monitoring.site_overview.back_site') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    @include('portal.monitoring.detail')
    @include('portal.monitoring.help')
</div>
</x-ui.scope>
@endsection
