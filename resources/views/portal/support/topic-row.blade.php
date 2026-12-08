@php($selectedUserIds = array_map('strval', $row['responsible_user_ids'] ?? []))
<details class="portal-card support-topic" data-topic-row data-topic-index="{{ $index }}" @if($expanded) open @endif>
    <summary class="support-topic-summary">
        <span class="support-topic-number">{{ $rowNumber }}</span>
        <span class="support-topic-heading"><strong data-topic-label>{{ ($row['label'] ?? '') ?: __('portal.support.new_topic') }}</strong><small class="portal-soft">{{ !empty($row['id']) ? 'ID: '.$row['id'] : __('portal.support.new_topic') }} · {{ ($row['telegram_chat_id'] ?? '') ?: 'Chat ID не вказано' }} · <span data-topic-responsible-count>{{ count($selectedUserIds) }} відпов.</span></small></span>
        <span class="badge rounded-pill text-bg-{{ !empty($row['is_active']) ? 'success' : 'secondary' }}" data-topic-status>{{ !empty($row['is_active']) ? 'Активний' : 'Неактивний' }}</span>
        <i class="bi bi-chevron-down" aria-hidden="true"></i>
    </summary>
    <div class="support-topic-body">
        <input type="hidden" name="topics[{{ $index }}][id]" value="{{ $row['id'] ?? '' }}">
        <div class="support-topic-fields">
            <div><label for="topic-{{ $index }}-label" class="form-label">{{ __('portal.name') }}</label>
                <input @readonly(!auth()->user()->canPortal('support.write')) id="topic-{{ $index }}-label" type="text" name="topics[{{ $index }}][label]" class="form-control" value="{{ $row['label'] ?? '' }}" placeholder="{{ __('portal.support.topic_name_placeholder') }}" data-topic-name></div>
            <div><label for="topic-{{ $index }}-chat" class="form-label">{{ __('portal.support.chat_id') }}</label>
                <input @readonly(!auth()->user()->canPortal('support.write')) id="topic-{{ $index }}-chat" type="text" name="topics[{{ $index }}][telegram_chat_id]" class="form-control" value="{{ $row['telegram_chat_id'] ?? '' }}" placeholder="{{ __('portal.support.chat_id_placeholder') }}"></div>
            <div><label for="topic-{{ $index }}-sort" class="form-label">{{ __('portal.sort_order') }}</label>
                <input @readonly(!auth()->user()->canPortal('support.write')) id="topic-{{ $index }}-sort" type="number" name="topics[{{ $index }}][sort_order]" class="form-control" min="0" value="{{ $row['sort_order'] ?? 0 }}"></div>
            <div><label for="topic-{{ $index }}-role" class="form-label">Резервна роль</label>
                <input @readonly(!auth()->user()->canPortal('support.write')) id="topic-{{ $index }}-role" type="text" name="topics[{{ $index }}][assigned_role]" class="form-control" value="{{ $row['assigned_role'] ?? '' }}" placeholder="{{ __('portal.support.fallback_role_placeholder') }}"></div>
        </div>
        <label class="form-check form-switch my-3" for="topic-{{ $index }}-active"><input id="topic-{{ $index }}-active" type="checkbox" class="form-check-input" name="topics[{{ $index }}][is_active]" value="1" @checked((bool) ($row['is_active'] ?? false)) @disabled(!auth()->user()->canPortal('support.write')) data-topic-active><span class="form-check-label">{{ __('portal.active') }}</span></label>
        <fieldset class="support-picker" data-support-picker>
            <legend class="form-label">{{ __('portal.support.responsible_users') }}</legend>
            <div class="support-picker-selected" data-picker-selected aria-live="polite"></div>
            <details class="support-picker-options" open>
                <summary><span>Обрати співробітників</span><span class="portal-soft" data-picker-count>{{ count($selectedUserIds) }} обрано</span></summary>
                <div class="support-picker-content">
                    <div data-picker-search-wrap hidden><label for="topic-{{ $index }}-search" class="visually-hidden">Пошук співробітника</label><input id="topic-{{ $index }}-search" type="search" class="form-control mb-2" placeholder="Пошук за ім’ям або роллю" data-picker-search autocomplete="off"></div>
                    <div class="support-picker-list">
                    @forelse($users as $user)
                        <label class="support-picker-choice" data-picker-choice>
                            <input type="checkbox" class="form-check-input" name="topics[{{ $index }}][responsible_user_ids][]" value="{{ $user->id }}" @checked(in_array((string) $user->id, $selectedUserIds, true)) @disabled(!auth()->user()->canPortal('support.write')) data-picker-label="{{ $user->displayName() }}" data-picker-role="{{ $user->role?->label }}">
                            <span><strong>{{ $user->displayName() }}</strong><small class="portal-soft">{{ $user->role?->label ?: __('portal.empty') }}</small></span>
                        </label>
                    @empty<p class="portal-soft small mb-0">Співробітників немає.</p>@endforelse
                    </div>
                    <p class="portal-soft small mb-0" data-picker-no-results role="status" hidden>Співробітників за цим пошуком не знайдено.</p>
                </div>
            </details>
            <p class="form-text mb-0">{{ __('portal.support.responsible_users_hint') }}</p>
        </fieldset>
        @foreach(['label', 'telegram_chat_id', 'sort_order', 'assigned_role', 'is_active', 'responsible_user_ids'] as $field)
            @error('topics.'.$index.'.'.$field)<p class="text-danger small mb-0">{{ $message }}</p>@enderror
        @endforeach
        @foreach($errors->get('topics.'.$index.'.responsible_user_ids.*') as $messages)@foreach($messages as $error)<p class="text-danger small mb-0">{{ $error }}</p>@endforeach @endforeach
    </div>
</details>
