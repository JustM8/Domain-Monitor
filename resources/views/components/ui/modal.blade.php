@props(['id', 'title', 'size' => null])
<div {{ $attributes->class(['modal', 'fade', 'adm-modal', 'adm-ui'])->merge(['id' => $id]) }} data-ui-modal tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered {{ in_array($size, ['sm','lg','xl'], true) ? 'modal-'.$size : '' }}"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="{{ $id }}-title">{{ $title }}</h2><button type="button" class="adm-modal-close" data-bs-dismiss="modal" aria-label="{{ __('portal.shell.close') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
        <div class="modal-body">{{ $slot }}</div>
        @isset($footer)<div class="modal-footer">{{ $footer }}</div>@endisset
    </div></div>
</div>
