@extends('layouts.portal')

@section('page_title', __('portal.status_new'))
@section('content')
<div class="adm-ui portal-card p-4 col-lg-6">
    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
        <div>
            <h1 class="h5 mb-1">{{ __('portal.status_new') }}</h1>
            <div class="portal-soft small">{{ __('portal.statuses_settings') }}</div>
        </div>
        @can('statuses.read')<a class="btn btn-outline-secondary" href="{{ route('portal.statuses.index') }}">{{ __('portal.statuses') }}</a>@endcan
    </div>
    @can('statuses.write')<form data-ui-form method="POST" action="{{ route('portal.statuses.store') }}" class="vstack gap-3">
        @csrf
        <x-ui.validation-summary />
        <x-ui.input name="name" :label="__('portal.name')" required />
        <div class="row g-2">
            <div class="col-md-4">
                <label class="form-label" for="status-color">{{ __('portal.color') }} <x-ui.info-tooltip :text="__('ui.status_color_help')" /></label>
                <input id="status-color" name="color" class="form-control form-control-color" type="color" value="{{ old('color', '#64748b') }}" required>
                <x-ui.field-error name="color" />
            </div>
            <div class="col-md-8">
                <x-ui.input name="color_value" :label="__('portal.color_value')" value="#64748b" />
            </div>
        </div>
        <x-ui.input name="sort_order" :label="__('portal.sort_order')" type="number" value="0" min="0" max="9999" />
        <div class="d-flex gap-2 flex-wrap">
            <x-ui.button type="submit">{{ __('portal.save') }}</x-ui.button>
            @can('statuses.read')<a class="btn btn-outline-secondary" href="{{ route('portal.statuses.index') }}">{{ __('portal.statuses') }}</a>@endcan
        </div>
    </form>@endcan

    <hr class="my-4">
    <div class="d-flex flex-wrap gap-2">
        @foreach($defaultStatuses as $defaultStatus)
            <x-ui.business-status :color="$defaultStatus['color']" class="px-3 py-2">
                {{ $defaultStatus['name'] }}
            </x-ui.business-status>
        @endforeach
    </div>
</div>
@endsection
