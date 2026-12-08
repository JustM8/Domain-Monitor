<div class="vstack gap-2 small support-assignments">
    @forelse($company->supportUsers->groupBy('pivot.support_topic_id') as $topicId => $people)
        <div>
            <span class="fw-semibold">{{ $assignmentTopics->get($topicId)?->displayLabel() ?? 'Напрям недоступний' }}</span>
            @if(! $assignmentTopics->get($topicId)?->is_active)<span class="portal-soft">(неактивний)</span>@endif
            @if($showPeople ?? false)<span class="portal-soft">— {{ $people->map(fn ($person) => $person->displayName())->implode(', ') }}</span>@endif
        </div>
    @empty
        <span class="portal-soft">Немає призначень.</span>
    @endforelse
</div>