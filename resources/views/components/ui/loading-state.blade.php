@props(['label' => null])
<div {{ $attributes->class(['adm-loading-state']) }} role="status" aria-live="polite"><span class="adm-loading-spinner" aria-hidden="true"></span><span>{{ $label ?: __('portal.shell.loading') }}</span>{{ $slot }}</div>
