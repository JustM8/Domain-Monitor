@props(['caption' => null, 'headers' => [], 'scrollNavigation' => false, 'regionId' => null, 'tableClass' => 'adm-table'])
@php($scrollId = $scrollNavigation ? ($regionId ?: 'adm-table-'.\Illuminate\Support\Str::uuid()) : null)
@php($tableName = $caption ?: __('ui.table_region'))
@if($scrollNavigation)
<div class="adm-table-navigation" data-ui-table data-scroll-start="{{ __('ui.table_more_right') }}" data-scroll-middle="{{ __('ui.table_more_both') }}" data-scroll-end="{{ __('ui.table_more_left') }}" data-scroll-fit="{{ __('ui.table_fits') }}">
    <p class="adm-table-native-hint" id="{{ $scrollId }}-hint" data-ui-table-hint>{{ __('ui.table_native_hint') }}</p>
    <div class="adm-ui adm-table-navigation-controls" data-ui-table-controls hidden>
        <div class="adm-table-navigation-copy"><strong>{{ $tableName }}</strong><span data-ui-table-message>{{ __('ui.table_more_right') }}</span></div>
        <div class="adm-table-navigation-buttons">
            <x-ui.button variant="outline" icon="chevron-left" data-ui-table-left :aria-controls="$scrollId" :aria-label="__('ui.table_scroll_left', ['table' => $tableName])" disabled />
            <x-ui.button variant="outline" icon="chevron-right" data-ui-table-right :aria-controls="$scrollId" :aria-label="__('ui.table_scroll_right', ['table' => $tableName])" disabled />
        </div>
        <progress class="adm-table-scroll-progress" data-ui-table-progress max="100" value="0" aria-label="{{ __('ui.table_scroll_position') }}"></progress>
    </div>
    <div class="adm-table-navigation-viewport">
@endif
<div class="adm-table-wrap{{ $scrollNavigation ? ' adm-table-navigation-region' : '' }}" tabindex="0" @if($scrollNavigation) id="{{ $scrollId }}" role="region" aria-label="{{ $tableName }}" aria-describedby="{{ $scrollId }}-hint" data-ui-table-region @elseif($caption) aria-label="{{ $caption }}" @endif>
    <table {{ $attributes->class([$tableClass]) }}>@if($caption)<caption class="visually-hidden">{{ $caption }}</caption>@endif
        @isset($head)<thead>{{ $head }}</thead>@else @if($headers)<thead><tr>@foreach($headers as $header)<th scope="col">{{ $header }}</th>@endforeach</tr></thead>@endif @endisset
        <tbody>{{ $slot }}</tbody>
        @isset($foot)<tfoot>{{ $foot }}</tfoot>@endisset
    </table>
</div>
@if($scrollNavigation)
    </div>
</div>
@endif
