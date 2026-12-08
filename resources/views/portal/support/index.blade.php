@extends('layouts.portal')

@section('content')
<div class="adm-ui support-ui">
@if($interruptedUpdates)
<div class="alert alert-warning">Перервані події Telegram: {{ $interruptedUpdates }}. Потрібна звірка адміністратором; автоматичне повторне надсилання зупинене, щоб уникнути дублів.</div>
@endif
<div class="portal-card p-4 mb-3">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div>
            <h1 class="h4 mb-1">{{ __('portal.support.tickets') }}</h1>
            <div class="portal-soft small">Звернення клієнтів, відповідальні та історія роботи в одному місці.</div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @if(auth()->user()->portalIsActive() && in_array(auth()->user()->role?->name, ['admin', 'pm', 'manager'], true))<a class="btn btn-outline-primary btn-sm" href="{{ route('portal.support.companies.index', ['scope' => 'mine']) }}">Мої компанії</a>@endif
            @can('support.read')<a class="btn btn-outline-secondary btn-sm" href="{{ route('portal.support.analytics') }}">Аналітика</a>@endcan
            <span class="portal-chip"><i class="bi bi-inboxes"></i><span>{{ $tickets->total() }}</span></span>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="portal-card p-3 h-100 support-kpi">
            <div class="portal-soft small">Відкриті</div>
            <div class="fs-4 fw-bold">{{ $stats['open'] ?? 0 }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="portal-card p-3 h-100 support-kpi">
            <div class="portal-soft small">В роботі</div>
            <div class="fs-4 fw-bold">{{ $stats['in_progress'] ?? 0 }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="portal-card p-3 h-100 support-kpi">
            <div class="portal-soft small">Закриті</div>
            <div class="fs-4 fw-bold">{{ $stats['closed'] ?? 0 }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="portal-card p-3 h-100 support-kpi">
            <div class="portal-soft small">Середня оцінка</div>
            <div class="fs-4 fw-bold">{{ $stats['avg_rating'] ?? 0 }}</div>
        </div>
    </div>
</div>

<div class="portal-card p-3 mb-3">
    <form method="GET" class="support-filters">
        <div class="col-lg-4">
            <label for="support-search" class="form-label">Пошук звернення</label>
            <input id="support-search" type="search" name="search" class="form-control" value="{{ $search }}" placeholder="{{ __('portal.search') }}">
        </div>
        <details class="support-filter-details" open data-support-filters>
        <summary>Статус і напрям @if($status || $type)<span class="badge text-bg-primary">Активні</span>@endif</summary>
        <div class="support-filter-selects">
        <div>
            <label for="support-status" class="form-label">Статус</label>
            <select id="support-status" name="status" class="form-select">
                <option value="">{{ __('portal.status') }}</option>
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="support-type" class="form-label">Напрям / тема</label>
            <select id="support-type" name="type" class="form-select">
                <option value="">{{ __('portal.support.topic') }}</option>
                @foreach($types as $value => $label)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        </div>
        </details>
        <div class="support-filter-actions">
            <button class="btn btn-outline-secondary w-100"><i class="bi bi-search" aria-hidden="true"></i> {{ __('portal.find') }}</button>
            <a class="btn btn-outline-secondary" href="{{ route('portal.support.index') }}">Скинути</a>
        </div>
    </form>
</div>

<div class="portal-card p-0 overflow-hidden">
    
        <x-ui.table caption="Звернення підтримки" scroll-navigation region-id="support-support-ticket-table" table-class="" class="table align-middle mb-0 support-directory support-ticket-table">
            <x-slot:head>
            <tr>
                <th scope="col">#</th>
                <th scope="col">{{ __('portal.support.client') }}</th>
                <th scope="col">Відповідали</th>
                <th scope="col">{{ __('portal.support.ticket') }}</th>
                <th scope="col">{{ __('portal.support.assigned') }}</th>
                <th scope="col" title="Час до першої відповіді">Перша відповідь</th>
                <th scope="col" title="Час до закриття">До закриття</th>
                <th scope="col">Оцінка</th>
                <th scope="col">{{ __('portal.support.created_at') }}</th>
                <th scope="col">{{ __('portal.actions') }}</th>
            </tr>
            </x-slot:head>
            
            @forelse($tickets as $ticket)
                @php $firstMessage = $ticket->messages->firstWhere('direction', 'client'); @endphp
                <tr>
                    <td data-label="Номер / сесія" class="text-nowrap">
                        <div class="fw-semibold" title="{{ $ticket->displayLabel() }}">#{{ str_pad((string) ($ticket->number_in_session ?? '?'), 5, '0', STR_PAD_LEFT) }}</div>
                        <div class="small portal-soft">{{ $ticket->session?->number ?? __('portal.empty') }}</div>
                    </td>
                    <td data-label="Клієнт">
                        <div class="fw-semibold">{{ $ticket->client?->displayName() ?? __('portal.empty') }}</div>
                        <div class="small portal-soft">{{ $ticket->client?->email ?? __('portal.empty') }}</div>
                    </td>
                    <td data-label="Відповідали">
                        @php
                            $responders = $ticket->messages
                                ->where('direction', 'staff')
                                ->map(function ($message) {
                                    if ($message->sentBy) {
                                        $telegram = $message->sentBy->telegram_username ? ' (@'.ltrim($message->sentBy->telegram_username, '@').')' : '';

                                        return $message->sentBy->displayName().$telegram;
                                    }

                                    if ($message->telegram_username) {
                                        return '@'.ltrim($message->telegram_username, '@').' · не верифіковано';
                                    }

                                    return null;
                                })
                                ->filter()
                                ->unique()
                                ->values();
                        @endphp
                        @if($responders->isNotEmpty())
                            <div class="fw-semibold">{{ $responders->take(2)->implode(', ') }}</div>
                            @if($responders->count() > 2)
                                <div class="small portal-soft">+{{ $responders->count() - 2 }}</div>
                            @endif
                        @else
                            <div class="portal-soft">{{ __('portal.empty') }}</div>
                        @endif
                    </td>
                    <td data-label="Звернення">
                        <div class="d-flex gap-2 flex-wrap mb-1">
                            <span class="badge rounded-pill text-bg-{{ $ticket->statusBadgeClass() }}">{{ $ticket->statusLabel() }}</span>
                            <span class="badge rounded-pill text-bg-{{ $ticket->typeBadgeClass() }}">{{ $ticket->typeLabel() }}</span>
                            @if($ticket->sent_to_pm)
                                <span class="badge rounded-pill text-bg-dark">PM</span>
                            @endif
                        </div>
                        <div class="support-subject">
                            {{ $ticket->subject }}
                        </div>
                        @include('portal.support.text-preview', ['previewText' => $firstMessage?->body, 'previewLabel' => 'Перше повідомлення', 'previewIconOnly' => false])
                    </td>
                    <td data-label="Відповідальний">{{ $ticket->responsibleLabel() }}</td>
                    <td data-label="Перша відповідь">{{ $ticket->first_response_at ? $ticket->created_at->diffForHumans($ticket->first_response_at, true) : '—' }}</td>
                    @php $closureSeconds = $ticket->closureSeconds(); @endphp
                    <td data-label="До закриття">{{ $closureSeconds !== null ? sprintf('%02d:%02d:%02d', intdiv($closureSeconds, 3600), intdiv($closureSeconds % 3600, 60), $closureSeconds % 60) : '—' }}</td>
                    <td data-label="Оцінка">
                        <div class="support-rating"><span class="fw-semibold">@if($ticket->customer_rating !== null)<i class="bi bi-star-fill" aria-hidden="true"></i> {{ $ticket->customer_rating }}@elseif(!filled($ticket->customer_rating_comment))—@endif</span>
                        @include('portal.support.text-preview', ['previewText' => $ticket->customer_rating_comment, 'previewLabel' => 'Коментар до оцінки', 'previewIconOnly' => true])</div>
                    </td>
                    <td data-label="Створено"><time datetime="{{ $ticket->created_at?->toIso8601String() }}" title="{{ \App\Modules\Shared\Support\PortalTime::display($ticket->created_at, 'd.m.Y H:i', '') }}"><span class="support-created-date">{{ \App\Modules\Shared\Support\PortalTime::display($ticket->created_at, 'd.m.Y', '') }}</span><span class="support-created-time">{{ \App\Modules\Shared\Support\PortalTime::display($ticket->created_at, 'H:i', '') }}</span></time></td>
                    <td data-label="Дії" class="text-nowrap">
                        @can('support.read')<a class="btn btn-sm btn-primary" href="{{ route('portal.support.show', $ticket) }}">Відкрити <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>@endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10"><x-ui.empty-state title="Звернень за цим вибором немає" description="Змініть пошук або фільтри, щоб знайти потрібне звернення." /></td>
                </tr>
            @endforelse
            
        </x-ui.table>

    <div class="p-3">
        {{ $tickets->links() }}
    </div>
</div>
</div>
@endsection
