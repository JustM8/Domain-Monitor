@can('monitoring.write')
    <details id="add-check" class="adm-card adm-create-monitor" @if($errors->any() && !old('_monitor_edit')) open @endif>
        <summary class="adm-card-header">{{ __('portal.monitoring.site_overview.add') }}</summary>
        <div class="adm-card-body">
            <form data-ui-form method="POST" action="{{ route('portal.monitoring.store') }}">@csrf
                @if(isset($forSite))
                    <input type="hidden" name="site_id" value="{{ $forSite->id }}">
                    <p class="adm-field-help">{{ __('portal.monitoring.site_overview.add_help') }}</p>
                @else
                    <div class="adm-field"><label for="monitor-create-site">{{ __('portal.monitoring.labels.site') }}</label><select id="monitor-create-site" class="form-select" name="site_id" required>@foreach($sites as $item)<option value="{{ $item->id }}" @selected((string) old('site_id') === (string) $item->id)>{{ $item->name }}</option>@endforeach</select><x-ui.field-error name="site_id" /></div>
                @endif
                @include('portal.monitoring.fields', ['monitor' => null, 'selectedRecipients' => []])
                <div class="adm-form-actions"><x-ui.button type="submit" icon="plus-lg">{{ __('portal.monitoring.actions.create') }}</x-ui.button></div>
            </form>
        </div>
    </details>
@endcan
