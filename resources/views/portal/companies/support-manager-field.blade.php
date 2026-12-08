@can('companies.assign')
@php
    $existingAssignments = isset($company) ? $company->supportUsers : collect();
    $eligibleUserIds = $supportUsers->pluck('id');
    $unavailable = $existingAssignments->filter(fn ($user) =>
        ! ($assignmentTopics->get($user->pivot->support_topic_id)?->is_active)
        || ! $eligibleUserIds->contains($user->id));
    $submittedRows = collect(old('support_assignments', []))->keyBy('topic_id');
@endphp
<fieldset class="portal-surface p-3" data-company-assignments>
    <legend class="float-none w-auto fs-6 fw-semibold px-1 mb-1">Відповідальні за напрямками</legend>
    <p class="portal-soft small mb-3">Оберіть одного або кількох співробітників для кожного напряму. Порожній вибір дозволено.</p>
    <div class="vstack gap-3">
        @forelse($supportTopics as $topic)
            @php
                $selected = session()->hasOldInput('support_assignments')
                    ? collect($submittedRows->get($topic->id)['user_ids'] ?? [])->map(fn ($id) => (int) $id)->all()
                    : $existingAssignments->filter(fn ($user) => (int) $user->pivot->support_topic_id === (int) $topic->id)->pluck('id')->all();
                $row = $loop->index;
            @endphp
            <div class="d-flex flex-wrap align-items-start gap-2">
                <div class="flex-grow-1" style="flex-basis: 10rem; min-width: 0;">
                    <div class="fw-semibold pt-sm-2">{{ $topic->displayLabel() }}</div>
                </div>
                <div class="flex-grow-1" style="flex-basis: 14rem; min-width: 0;">
                    <input type="hidden" name="support_assignments[{{ $row }}][topic_id]" value="{{ $topic->id }}">
                    <details data-assignment-picker>
                        <summary class="form-control form-control-sm d-flex align-items-center justify-content-between gap-2">
                            <span data-picker-summary>Обрати співробітників</span><span aria-hidden="true">▾</span>
                        </summary>
                        <div class="border rounded p-2 mt-1">
                            <label class="visually-hidden" for="assignment-search-{{ $topic->id }}">Пошук співробітника: {{ $topic->displayLabel() }}</label>
                            <input type="search" id="assignment-search-{{ $topic->id }}" data-picker-search class="form-control form-control-sm mb-2" placeholder="Пошук за ім’ям або роллю" autocomplete="off" hidden>
                            <div class="vstack gap-1 overflow-auto" style="max-height: 13rem;">
                                @forelse($supportUsers as $user)
                                    <label class="d-flex align-items-center gap-2 rounded px-1 py-1" data-picker-option>
                                        <input class="form-check-input flex-shrink-0 mt-0" type="checkbox"
                                            name="support_assignments[{{ $row }}][user_ids][]" value="{{ $user->id }}"
                                            data-user-label="{{ $user->displayName() }} · {{ $user->role?->label }}"
                                            @checked(in_array($user->id, $selected, true))>
                                        <span class="small">{{ $user->displayName() }} <span class="portal-soft">· {{ $user->role?->label }}</span></span>
                                    </label>
                                @empty
                                    <div class="portal-soft small">Немає доступних Manager/PM.</div>
                                @endforelse
                            </div>
                            <div class="portal-soft small" data-picker-no-results hidden>Нікого не знайдено.</div>
                        </div>
                    </details>
                    <div class="d-flex flex-wrap gap-1 mt-2" data-picker-tags aria-live="polite">
                        @foreach($supportUsers->whereIn('id', $selected) as $user)
                            <span class="badge text-bg-light border">{{ $user->displayName() }}</span>
                        @endforeach
                    </div>
                    @error("support_assignments.$row")<div class="text-danger small">{{ $message }}</div>@enderror
                    @error("support_assignments.$row.topic_id")<div class="text-danger small">{{ $message }}</div>@enderror
                    @error("support_assignments.$row.user_ids")<div class="text-danger small">{{ $message }}</div>@enderror
                    @foreach($errors->get("support_assignments.$row.user_ids.*") as $messages)
                        @foreach($messages as $message)<div class="text-danger small">{{ $message }}</div>@endforeach
                    @endforeach
                </div>
            </div>
        @empty
            <div class="portal-soft small">Немає активних напрямів. Їх можна налаштувати у Support Settings.</div>
        @endforelse
    </div>
    @error('support_assignments')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
    @if($unavailable->isNotEmpty())
        <div class="border-top mt-3 pt-3 small">
            <div class="fw-semibold mb-1">Збережені недоступні призначення</div>
            <div class="portal-soft mb-2">Напрям або співробітник неактивний чи недоступний для вибору. Ці призначення збережуться.</div>
            @foreach($unavailable as $user)
                <div>{{ $assignmentTopics->get($user->pivot->support_topic_id)?->displayLabel() ?? 'Напрям недоступний' }} — {{ $user->displayName() }}</div>
            @endforeach
        </div>
    @endif
</fieldset>
@once
    @push('scripts')
        <script src="{{ asset('js/company-support-assignments.js') }}" defer></script>
    @endpush
@endonce
@endcan