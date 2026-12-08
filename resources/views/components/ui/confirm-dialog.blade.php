@props(['id' => 'admConfirmModal'])
<div {{ $attributes->class(['modal', 'fade', 'adm-modal', 'adm-ui'])->merge(['id' => $id]) }} data-ui-modal tabindex="-1" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-message" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="{{ $id }}-title" data-ui-confirm-title>{{ __('portal.shell.confirm_title') }}</h2><button type="button" class="adm-modal-close" data-bs-dismiss="modal" aria-label="{{ __('portal.shell.close') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>
        <div class="modal-body" id="{{ $id }}-message" data-ui-confirm-message>{{ $slot }}</div>
        <div class="modal-footer"><x-ui.button variant="secondary" data-bs-dismiss="modal">{{ __('portal.shell.cancel') }}</x-ui.button><x-ui.button data-ui-confirm-action data-default-label="{{ __('portal.shell.confirm_action') }}">{{ __('portal.shell.confirm_action') }}</x-ui.button></div>
    </div></div>
</div>
