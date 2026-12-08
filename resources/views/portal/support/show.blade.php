@extends('layouts.portal')

@section('content')
<div class="adm-ui support-ui">
<div class="portal-card p-4 mb-3">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                <h1 class="h4 mb-0">{{ $ticket->displayLabel() }}</h1>
                
                <span class="badge rounded-pill text-bg-{{ $ticket->statusBadgeClass() }}">{{ $ticket->statusLabel() }}</span>
                <span class="badge rounded-pill text-bg-{{ $ticket->typeBadgeClass() }}">{{ $ticket->typeLabel() }}</span>
                @if($ticket->sent_to_pm)
                    <span class="badge rounded-pill text-bg-dark">Надіслано PM</span>
                @endif
            </div>
            <h2 class="h5 support-ticket-subject">{{ $ticket->subject }}</h2>
            <div class="portal-soft">
                {{ $ticket->session?->number ?? __('portal.empty') }}
                ·
                {{ $ticket->session?->topic?->displayLabel() ?? __('portal.empty') }}
            </div>
        </div>
        <div class="d-flex gap-2 flex-wrap support-ticket-actions">
            <a class="btn btn-outline-secondary" href="{{ route('portal.support.index') }}">До звернень</a>
            @can('support.reply')<a class="btn btn-primary" href="#support-reply-body">Відповісти</a>@endcan
            @can('support.write')<form data-ui-form method="POST" action="{{ route('portal.support.status', $ticket) }}">
                @csrf
                <input type="hidden" name="status" value="{{ \App\Modules\TelegramSupport\Models\SupportTicket::STATUS_IN_PROGRESS }}">
                <button class="btn btn-outline-primary">{{ __('portal.support.status.in_progress') }}</button>
            </form>@endcan
            @can('support.write')<form data-ui-form method="POST" action="{{ route('portal.support.status', $ticket) }}">
                @csrf
                <input type="hidden" name="status" value="{{ \App\Modules\TelegramSupport\Models\SupportTicket::STATUS_CLOSED }}">
                <button class="btn {{ $ticket->isClosed() ? 'btn-outline-secondary' : 'btn-success' }}" @disabled($ticket->isClosed())>{{ __('portal.support.close') }}</button>
            </form>@endcan
            @can('support.write')<form data-ui-form method="POST" action="{{ route('portal.support.pm', $ticket) }}">
                @csrf
                <button class="btn {{ $ticket->sent_to_pm ? 'btn-dark' : 'btn-outline-dark' }}">{{ $ticket->sent_to_pm ? 'PM позначено' : 'Позначити PM' }}</button>
            </form>@endcan
        </div>
    </div>
</div>

<div class="support-ticket-layout">
    <aside class="support-ticket-aside">
        <div class="portal-card p-3">
            <details open class="support-facts-disclosure"><summary class="h6">{{ __('portal.support.session_details') }}</summary>
            <div class="support-facts">
                <div>
                    <div class="portal-soft small">{{ __('portal.support.client') }}</div>
                    <div class="fw-semibold">{{ $ticket->client?->displayName() ?? __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.support.company') }}</div>
                    <div class="fw-semibold">{{ $ticket->client?->companyDisplayName() ?? __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.support.email') }}</div>
                    <div class="fw-semibold">{{ $ticket->client?->email ?? __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.support.phone') }}</div>
                    <div class="fw-semibold">{{ $ticket->client?->phone ?? __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.support.position') }}</div>
                    <div class="fw-semibold">{{ $ticket->client?->position ?? __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.support.assigned') }}</div>
                    <div class="fw-semibold">{{ $ticket->responsibleLabel() }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.support.topic') }}</div>
                    <div class="fw-semibold">{{ $ticket->session?->topic?->displayLabel() ?? __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.support.session') }}</div>
                    <div class="fw-semibold">{{ $ticket->session?->number ?? __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.support.status_label') }}</div>
                    <div class="fw-semibold">{{ $ticket->session?->statusLabel() ?? __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.support.requests') }}</div>
                    <div class="fw-semibold">{{ $ticket->session?->tickets?->count() ?? 0 }}</div>
                </div>
                <div>
                    <div class="portal-soft small">Час до першої відповіді</div>
                    <div class="fw-semibold">{{ $ticket->first_response_at ? $ticket->created_at->diffForHumans($ticket->first_response_at, true) : __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">Час до закриття</div>
                    <div class="fw-semibold">{{ $ticket->closureSeconds() ? gmdate('H:i:s', $ticket->closureSeconds()) : __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">Оцінка</div>
                    <div class="fw-semibold">{{ $ticket->customer_rating ?? __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">Коментар</div>
                    <div class="fw-semibold text-break">{{ $ticket->customer_rating_comment ?: __('portal.empty') }}</div>
                </div>
                <div>
                    <div class="portal-soft small">Метрика якості</div>
                    <div class="fw-semibold">{{ $ticket->responseQualityScore() }} / 100</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.support.created_at') }}</div>
                    <div class="fw-semibold">{{ \App\Modules\Shared\Support\PortalTime::display($ticket->session?->created_at, 'd.m.Y H:i', __('portal.empty')) }}</div>
                </div>
                <div>
                    <div class="portal-soft small">{{ __('portal.support.updated_at') }}</div>
                    <div class="fw-semibold">{{ \App\Modules\Shared\Support\PortalTime::display($ticket->session?->updated_at, 'd.m.Y H:i', __('portal.empty')) }}</div>
                </div>
                @if($ticket->session?->closed_at)
                    <div>
                        <div class="portal-soft small">{{ __('portal.support.close') }}</div>
                        <div class="fw-semibold">{{ \App\Modules\Shared\Support\PortalTime::display($ticket->session?->closed_at, 'd.m.Y H:i', '') }}</div>
                    </div>
                @endif
                @if(filled($ticket->session?->closed_note))
                    <div>
                        <div class="portal-soft small">{{ __('portal.note') }}</div>
                        <div class="fw-semibold text-break">{{ $ticket->session?->closed_note }}</div>
                    </div>
                @endif
            </div>
            </details>
        </div>

        <div class="portal-card p-4 mt-3">
            <h2 class="h5 mb-3">{{ __('portal.support.requests') }}</h2>
            <div class="vstack gap-2">
                @forelse($ticket->session?->tickets ?? collect() as $requestItem)
                    @can('support.read')<a class="portal-surface p-3 text-decoration-none {{ $requestItem->id === $ticket->id ? 'border border-primary' : '' }}" href="{{ route('portal.support.show', $requestItem) }}">
                        <div class="d-flex justify-content-between gap-2 flex-wrap">
                            <div class="fw-semibold">{{ $requestItem->displayLabel() }}</div>
                            <span class="badge rounded-pill text-bg-{{ $requestItem->statusBadgeClass() }}">{{ $requestItem->statusLabel() }}</span>
                        </div>
                        <div class="small portal-soft">{{ $requestItem->subject }}</div>
                    </a>@endcan
                @empty
                    <div class="portal-empty">{{ __('portal.empty') }}</div>
                @endforelse
            </div>
        </div>
    </aside>

    <div class="support-ticket-conversation">
        <div class="portal-card p-4 mb-3">
            <h2 class="h5 mb-3">{{ __('portal.support.messages') }}</h2>
            <div class="vstack gap-3">
                @forelse($ticket->messages as $message)
                    <article class="support-message support-message--{{ $message->direction === 'staff' ? 'staff' : 'client' }}">
                        <div class="d-flex justify-content-between gap-2 flex-wrap mb-2">
                            <div class="fw-semibold"><i class="bi bi-{{ $message->direction === 'staff' ? 'headset' : 'person-circle' }}" aria-hidden="true"></i> {{ $message->direction === 'staff' ? 'Команда підтримки' : ($message->direction === 'client' ? 'Клієнт' : $message->direction) }}</div>
                            <div class="small portal-soft">{{ \App\Modules\Shared\Support\PortalTime::display($message->created_at, 'd.m.Y H:i', '') }}</div>
                        </div>
                        @if($message->direction === 'staff')
                        @php
                            $staffTelegram = $message->sentBy?->telegram_username ?: $message->telegram_username;
                            $staffTelegramLabel = $staffTelegram ? '@'.ltrim($staffTelegram, '@') : null;
                        @endphp
                        <div class="small portal-soft mb-1">
                            @if($message->sentBy)
                                Менеджер: {{ $message->sentBy->displayName() }}@if($staffTelegramLabel) ({{ $staffTelegramLabel }})@endif
                            @elseif($staffTelegramLabel)
                                Staff ({{ $staffTelegramLabel }}, не верифіковано)
                            @else
                                Staff
                            @endif
                        </div>
                        <div class="small {{ $message->delivery_status === 'sent' ? 'text-success' : 'text-danger' }}">{{ ['sent' => 'Доставлено', 'pending' => 'Очікує доставки', 'failed' => 'Не доставлено'][$message->delivery_status] ?? $message->delivery_status }}</div>
                        @if($message->delivery_status !== 'sent')
                        <div class="small support-delivery-error">{{ $message->delivery_error }}</div>
                        @can('support.reply')<form class="mt-2" method="POST" action="{{ route('portal.support.reply.retry', [$ticket, $message]) }}">@csrf<button class="btn btn-sm btn-outline-primary">Повторити надсилання</button></form>@endcan
                        @endif
                        @endif
                        @if(filled($message->body))
                            <div class="support-message-body">{{ $message->body }}</div>
                        @endif
                        @if(filled(data_get($message->payload, 'attachment')))
                            <div class="support-attachment">
                                <i class="bi bi-paperclip" aria-hidden="true"></i>
                                <div><strong>{{ ['photo' => 'Фото', 'document' => 'Документ', 'video' => 'Відео'][data_get($message->payload, 'attachment.type', '')] ?? 'Вкладення' }}</strong>
                                @if(filled(data_get($message->payload, 'attachment.file_name')))<div>{{ data_get($message->payload, 'attachment.file_name') }}</div>@endif
                                @if(filled(data_get($message->payload, 'attachment.mime_type')))<div class="small portal-soft">{{ data_get($message->payload, 'attachment.mime_type') }}</div>@endif
                                @if(filled(data_get($message->payload, 'attachment.caption')))<div>{{ data_get($message->payload, 'attachment.caption') }}</div>@endif
                                @if(filled(data_get($message->payload, 'attachment.file_id')))
                                    <div class="support-attachment-actions">
                                        <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener" href="{{ route('portal.support.attachment', [$ticket, $message]) }}">Відкрити файл <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a>
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('portal.support.attachment', [$ticket, $message, 'download' => 1]) }}">Завантажити</a>
                                    </div>
                                    <div class="small portal-soft mt-1">До 20 МБ. Якщо формат не підтримує перегляд, файл буде завантажено.</div>
                                @else
                                    <div class="small portal-soft mt-2">Файл недоступний: Telegram ID не збережено. Потрібне повторне надсилання клієнтом.</div>
                                @endif</div>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="portal-empty">{{ __('portal.empty') }}</div>
                @endforelse
            </div>
        </div>

        <div class="portal-card p-4">
            <h2 class="h5 mb-3">{{ __('portal.support.reply') }}</h2>
            @can('support.reply')<form data-ui-form method="POST" action="{{ route('portal.support.reply', $ticket) }}" class="vstack gap-3">
                @csrf
                <label for="support-reply-body" class="form-label">{{ __('portal.support.message') }}</label>
                <textarea id="support-reply-body" name="body" class="form-control" rows="4" placeholder="{{ __('portal.support.message') }}" required>{{ old('body') }}</textarea>
                @error('body')<div class="small text-danger">{{ $message }}</div>@enderror
                <div>
                    <button class="btn btn-primary">{{ __('portal.support.reply') }}</button>
                </div>
            </form>@endcan
        </div>
    </div>
</div>
</div>
@endsection
