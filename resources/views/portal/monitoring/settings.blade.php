@extends('layouts.portal')
@section('content')
<x-ui.scope message-view="portal.monitoring.ui-message">
@php
    $settingGroups = [
        'pull' => ['default_check_interval_seconds','default_timeout_seconds','failure_threshold','failure_retry_seconds','recovery_threshold'],
        'certificate' => ['ssl_warning_days','ssl_critical_days','ssl_renewal_enabled'],
        'retention' => ['success_diagnostic_days','failed_diagnostic_days','manual_diagnostic_days','span_days','daily_years','run_days','failed_run_days','event_days','delivery_days'],
    ];
    $bounds = ['default_check_interval_seconds'=>[60,86400], 'default_timeout_seconds'=>[2,10], 'failure_threshold'=>[1,5], 'failure_retry_seconds'=>[30,300], 'recovery_threshold'=>[1,5], 'ssl_warning_days'=>[1,365], 'ssl_critical_days'=>[1,365], 'success_diagnostic_days'=>[1,14], 'failed_diagnostic_days'=>[1,14], 'manual_diagnostic_days'=>[1,14], 'span_days'=>[1,90], 'daily_years'=>[1,3], 'run_days'=>[1,7], 'failed_run_days'=>[1,30], 'event_days'=>[1,180], 'delivery_days'=>[1,90]];
    $settingHelp = ['default_check_interval_seconds'=>'interval','default_timeout_seconds'=>'timeout','failure_threshold'=>'thresholds','failure_retry_seconds'=>'retry','recovery_threshold'=>'thresholds','ssl_renewal_enabled'=>'ssl_renewal'];
@endphp
<div class="monitoring-ui">
    <x-ui.page-header :title="__('portal.monitoring.settings_title')" :subtitle="__('portal.monitoring.settings_subtitle')"><x-slot:actions><x-ui.button :href="route('portal.monitoring.index')" variant="secondary" icon="arrow-left">{{ __('portal.monitoring.actions.back') }}</x-ui.button></x-slot:actions></x-ui.page-header>
    <x-ui.info-help :text="__('portal.monitoring.settings.change_help')" />
    <form data-ui-form method="POST" action="{{ route('portal.monitoring.settings.save') }}">@csrf
        <fieldset class="adm-settings-fieldset" @disabled(! auth()->user()->canPortal('monitoring.write'))>
            @foreach($settingGroups as $group=>$keys)
                <section class="adm-card"><header class="adm-card-header"><h2>{{ __('portal.monitoring.sections.'.$group) }}</h2></header><div class="adm-card-body adm-form-grid">
                    @foreach($keys as $key)
                        <div class="adm-field"><label for="setting-{{ $key }}">{{ __('portal.monitoring.settings.'.$key) }} @if(isset($settingHelp[$key]))<x-ui.info-tooltip :text="__('portal.monitoring.help.'.$settingHelp[$key])" />@endif</label>
                            @if($key === 'ssl_renewal_enabled')
                                <select id="setting-{{ $key }}" class="form-select" required name="{{ $key }}"><option value="1" @selected((string) old($key,$settings->$key)==='1')>{{ __('portal.monitoring.labels.on') }}</option><option value="0" @selected((string) old($key,$settings->$key)==='0')>{{ __('portal.monitoring.labels.off') }}</option></select>
                            @else
                                <input id="setting-{{ $key }}" type="number" class="form-control" required name="{{ $key }}" min="{{ $bounds[$key][0] }}" max="{{ $bounds[$key][1] }}" value="{{ old($key,$settings->$key) }}" aria-describedby="field-error-{{ str_replace('_','-',$key) }}">
                            @endif
                            <x-ui.field-error :name="$key" />
                            @if($key === 'success_diagnostic_days')<span class="adm-field-help">{{ __('portal.monitoring.settings.success_help') }}</span>@endif
                        </div>
                    @endforeach
                    @if($group==='pull')
                    @elseif($group==='certificate')<x-ui.info-help class="adm-field-wide" :text="__('portal.monitoring.settings.ssl_help')" />
                    @else<x-ui.info-help class="adm-field-wide" :text="__('portal.monitoring.help.retention')" />@endif
                </div></section>
            @endforeach
            <section class="adm-card"><header class="adm-card-header"><h2>{{ __('portal.monitoring.labels.responsible') }}</h2></header><div class="adm-card-body">
                <x-ui.info-help :text="__('portal.monitoring.help.recipients')" />
                <div class="adm-checkbox-list">@forelse($users as $u)<label class="adm-checkbox"><input type="checkbox" name="recipient_ids[]" value="{{ $u->id }}" @checked(in_array($u->id,old('recipient_ids',$selectedRecipients)))> {{ $u->name }}</label>@empty<x-ui.empty-state :title="__('portal.monitoring.empty.users')" :description="__('portal.monitoring.empty.users_description')" icon="people" />@endforelse</div><x-ui.field-error name="recipient_ids" />
            </div></section>
            @can('monitoring.write')<div class="adm-form-actions"><x-ui.button type="submit" icon="check-lg">{{ __('portal.monitoring.actions.save') }}</x-ui.button></div>@endcan
        </fieldset>
    </form>
    <p class="adm-monitor-meta">{{ __('portal.monitoring.labels.kyiv') }}</p>
    @include('portal.monitoring.help')
</div>
</x-ui.scope>
@endsection