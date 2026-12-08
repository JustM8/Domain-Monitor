@props(['sites', 'selected' => [], 'readonly' => false, 'required' => false, 'id' => 'access-sites'])
@php($selectedIds = array_map('strval', (array) old('site_ids', $selected)))
<div class="adm-field access-site-picker" data-site-picker data-selected='@json($selectedIds)' data-readonly="{{ $readonly ? 'true' : 'false' }}">
    <div data-site-picker-fallback>
        <label for="{{ $id }}">{{ __('portal.linked_sites') }}@if($required)<span aria-hidden="true"> *</span>@endif</label>
        <select id="{{ $id }}" name="site_ids[]" multiple size="6" class="form-select" data-site-picker-native @disabled($readonly) @required($required) aria-describedby="{{ $id }}-help{{ $errors->has('site_ids') || $errors->has('site_ids.*') ? ' '.$id.'-error' : '' }}" @if($errors->has('site_ids') || $errors->has('site_ids.*')) aria-invalid="true" @endif>
            @foreach($sites as $site)<option value="{{ $site->id }}" data-search="{{ $site->url }} {{ $site->siteTypeLabel() }} {{ $site->environmentLabel() }}" @selected(in_array((string) $site->id, $selectedIds, true))>{{ $site->name }}</option>@endforeach
        </select>
    </div>
    <div data-site-picker-enhanced hidden>
        <span class="access-field-label" id="{{ $id }}-label">{{ __('portal.linked_sites') }}@if($required)<span aria-hidden="true"> *</span>@endif</span>
        <div class="access-site-selected" data-site-picker-selected aria-labelledby="{{ $id }}-label"></div>
        <label class="visually-hidden" for="{{ $id }}-search">Пошук сайтів за назвою або адресою</label>
        <input id="{{ $id }}-search" class="form-control" type="search" role="combobox" aria-autocomplete="list" aria-controls="{{ $id }}-results" aria-expanded="false" aria-describedby="{{ $id }}-help{{ $errors->has('site_ids') || $errors->has('site_ids.*') ? ' '.$id.'-error' : '' }}" @if($errors->has('site_ids') || $errors->has('site_ids.*')) aria-invalid="true" @endif placeholder="Знайти сайт за назвою або адресою" autocomplete="off" data-site-picker-search @disabled($readonly)>
        <div id="{{ $id }}-results" class="access-site-results" role="listbox" aria-label="Результати пошуку сайтів" data-site-picker-results hidden></div>
        <p class="adm-field-help" role="status" data-site-picker-status></p>
        <div data-site-picker-hidden></div>
    </div>
    <span class="adm-field-help" id="{{ $id }}-help">@if($readonly)Перегляд зв’язків. Ваші права не дозволяють їх змінювати.@else{{ $required ? 'Оберіть щонайменше один сайт.' : 'Можна пов’язати кілька сайтів або залишити список порожнім.' }} Пошук → ↑/↓ → Enter; Escape закриває результати.@endif</span>
    @if($errors->has('site_ids') || $errors->has('site_ids.*'))<p class="invalid-feedback d-block" id="{{ $id }}-error">{{ $errors->first('site_ids') ?: $errors->first('site_ids.*') }}</p>@endif
</div>
