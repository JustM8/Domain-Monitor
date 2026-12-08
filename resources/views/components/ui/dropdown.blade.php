@props(['id' => null, 'label' => null, 'align' => 'end'])
@php($dropdownId = $id ?: 'adm-dropdown-'.\Illuminate\Support\Str::uuid())
<div {{ $attributes->class(['dropdown', 'adm-dropdown']) }}>
    <button class="adm-button adm-button--secondary dropdown-toggle" type="button" id="{{ $dropdownId }}" data-bs-toggle="dropdown" aria-expanded="false">@isset($trigger){{ $trigger }}@else{{ $label ?: __('portal.shell.show_details') }}@endisset</button>
    <div class="dropdown-menu adm-menu {{ $align === 'end' ? 'dropdown-menu-end' : '' }}" aria-labelledby="{{ $dropdownId }}">{{ $slot }}</div>
</div>
