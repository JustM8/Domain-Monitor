@props(['message' => null, 'tone' => 'info', 'title' => null])
<div {{ $attributes->class(['toast', 'adm-toast', 'show'])->merge(['data-tone' => $tone]) }} role="status" aria-live="polite" aria-atomic="true">
    @if($title)<div class="toast-header"><strong class="me-auto">{{ $title }}</strong><button type="button" class="adm-toast-close" data-bs-dismiss="toast" aria-label="{{ __('portal.shell.close') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button></div>@endif
    <div class="toast-body">{{ $message }}{{ $slot }}</div>
</div>
