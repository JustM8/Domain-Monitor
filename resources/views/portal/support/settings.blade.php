@extends('layouts.portal')
@section('page_title', __('portal.support.settings'))
@section('page_subtitle', __('portal.support.settings_hint'))
@section('content')
@php
    $topicRows = old('topics');
    if (!is_array($topicRows)) {
        $topicRows = $topics->map(fn ($topic) => [
            'id' => $topic->id, 'label' => $topic->label, 'telegram_chat_id' => $topic->telegram_chat_id,
            'sort_order' => $topic->sort_order, 'assigned_role' => $topic->assigned_role,
            'is_active' => $topic->is_active ? 1 : 0, 'responsible_user_ids' => $topic->responsibleUsers->pluck('id')->all(),
        ])->values()->all();
    }
@endphp
<div class="adm-ui support-ui">
    <x-ui.page-header :title="__('portal.support.settings')" subtitle="Напрями, Telegram-групи та відповідальні співробітники.">
        <x-slot:actions>@can('support.write')<x-ui.button variant="outline" icon="plus-lg" id="support-topic-add">{{ __('portal.support.add_topic') }}</x-ui.button>@endcan</x-slot:actions>
    </x-ui.page-header>
    <form method="POST" action="{{ route('portal.support.settings.update') }}" id="support-settings-form" data-ui-form>
        @csrf
        <x-ui.validation-summary />
        <p class="portal-soft small">Розгорніть напрям, щоб змінити його параметри. Усі зміни зберігаються разом.</p>
        <div class="vstack gap-3" id="support-topic-rows">
            @foreach($topicRows as $index => $row)
                @include('portal.support.topic-row', ['index' => $index, 'row' => $row, 'rowNumber' => $loop->iteration, 'expanded' => $loop->first || $errors->has('topics.'.$index.'.*')])
            @endforeach
        </div>
        @if(!$topicRows)<p class="portal-card p-4 portal-soft" data-support-topics-empty>Напрямів поки немає. Додайте перший напрям підтримки.</p>@endif
        <div class="support-save-bar mt-3">
            <p class="portal-soft small mb-0">{{ __('portal.support.settings_buttons_hint') }}</p>
            @can('support.write')<x-ui.button type="submit" variant="primary" icon="check2">{{ __('portal.save') }}</x-ui.button>@endcan
        </div>
    </form>
    @can('support.write')
    <template id="support-topic-row-template">
        @include('portal.support.topic-row', ['index' => '__INDEX__', 'rowNumber' => '__INDEX_LABEL__', 'expanded' => true, 'row' => ['id' => '', 'label' => '', 'telegram_chat_id' => '', 'sort_order' => 0, 'assigned_role' => '', 'is_active' => 1, 'responsible_user_ids' => []]])
    </template>
    @endcan
</div>
@endsection
