@if(filled($previewText))
<details class="support-text-preview{{ !empty($previewIconOnly) ? ' support-text-preview--icon' : '' }}" data-support-preview>
    <summary data-support-preview-trigger aria-label="{{ $previewLabel }}">
        <i class="bi bi-chat-left-text" aria-hidden="true"></i><span{{ !empty($previewIconOnly) ? ' class=visually-hidden' : '' }}>{{ $previewLabel }}</span>
    </summary>
    <div class="support-preview-fallback" data-support-preview-text>{{ $previewText }}</div>
</details>
@endif
