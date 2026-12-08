@extends('layouts.portal')

@section('page_title', __('portal.support.analytics'))
@section('page_subtitle', 'Загальні метрики по зверненнях, оцінках, групах і менеджерах.')


@section('content')
<div class="adm-ui support-ui">
<div class="portal-card p-4 mb-3 support-analytics-hero">
    <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div>
            <h1 class="h4 mb-1">Support аналітика</h1>
            <div class="support-analytics-subtle small">Фактична робота менеджерів за підтвердженими Telegram-акаунтами.</div>
        </div>
        @can('support.read')<a class="btn btn-outline-secondary" href="{{ route('portal.support.index') }}">До списку звернень</a>@endcan
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-2">
        <div class="portal-card p-3 support-analytics-kpi h-100">
            <div class="support-analytics-subtle small mb-2">Всього</div>
            <div class="fs-2 fw-bold value">{{ $totals['all'] }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="portal-card p-3 support-analytics-kpi h-100">
            <div class="support-analytics-subtle small mb-2">Відкриті</div>
            <div class="fs-2 fw-bold value">{{ $totals['open'] }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="portal-card p-3 support-analytics-kpi h-100">
            <div class="support-analytics-subtle small mb-2">В роботі</div>
            <div class="fs-2 fw-bold value">{{ $totals['in_progress'] }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="portal-card p-3 support-analytics-kpi h-100">
            <div class="support-analytics-subtle small mb-2">Закриті</div>
            <div class="fs-2 fw-bold value">{{ $totals['closed'] }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="portal-card p-3 support-analytics-kpi h-100">
            <div class="support-analytics-subtle small mb-2">PM</div>
            <div class="fs-2 fw-bold value">{{ $totals['pm'] }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-2">
        <div class="portal-card p-3 support-analytics-kpi h-100">
            <div class="support-analytics-subtle small mb-2">Середня оцінка</div>
            <div class="fs-2 fw-bold value">{{ $totals['avg_rating'] }}</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-xl-6">
        <div class="portal-card p-4 support-chart-panel h-100">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-1">Статуси</h2>
                    <div class="support-analytics-subtle small">Як розподіляються звернення по станах.</div>
                </div>
            </div>
            <div class="support-analytics-chart">
                <canvas id="support-analytics-status-chart" role="img" aria-label="Статуси звернень; точні значення наведені нижче"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-6">
        <div class="portal-card p-4 support-chart-panel h-100">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-1">Оцінки</h2>
                    <div class="support-analytics-subtle small">Рейтинг клієнтів від 0 до 5.</div>
                </div>
            </div>
            <div class="support-analytics-chart">
                <canvas id="support-analytics-ratings-chart" role="img" aria-label="Розподіл оцінок; точні значення наведені нижче"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-6">
        <div class="portal-card p-4 support-chart-panel h-100">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-1">Топ груп</h2>
                    <div class="support-analytics-subtle small">Навантаження та закриття по групах.</div>
                </div>
            </div>
            <div class="support-analytics-chart">
                <canvas id="support-analytics-topics-chart" role="img" aria-label="Навантаження напрямів; точні значення наведені нижче"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-xl-6">
        <div class="portal-card p-4 support-chart-panel h-100">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-1">Топ менеджери</h2>
                    <div class="support-analytics-subtle small">Реальні відповіді, тікети й закриття менеджерів.</div>
                </div>
            </div>
            <div class="support-analytics-chart">
                <canvas id="support-analytics-managers-chart" role="img" aria-label="Результати менеджерів; точні значення наведені нижче"></canvas>
            </div>
        </div>
    </div>
</div>

<details class="portal-card p-3 mb-3 support-chart-data"><summary class="fw-semibold">Точні значення графіків</summary>
    <div class="support-chart-data-grid mt-3">
    @foreach(['status' => 'Статуси', 'ratings' => 'Оцінки', 'topics' => 'Напрями', 'managers' => 'Менеджери'] as $key => $label)
        <section><h2 class="h6">{{ $label }}</h2><ul class="list-unstyled mb-0">
        @foreach($chartData[$key]['labels'] ?? [] as $index => $labelValue)
            <li><strong>{{ $labelValue }}</strong>:
            @if(in_array($key, ['status', 'ratings'], true)){{ $chartData[$key]['values'][$index] ?? 0 }}
            @else Усього {{ $chartData[$key]['tickets'][$index] ?? 0 }} · Закриті {{ $chartData[$key]['closed'][$index] ?? 0 }} @endif</li>
        @endforeach
        </ul></section>
    @endforeach
    </div>
</details>
<div class="portal-card p-0 overflow-hidden">
    
        <x-ui.table caption="Результати менеджерів" scroll-navigation region-id="support-support-manager-table" table-class="" class="table align-middle mb-0 support-analytics-table support-directory support-manager-table">
            <x-slot:head>
            <tr>
                <th scope="col">Відповідальний</th>
                <th scope="col">Telegram</th>
                <th scope="col">Напрямки</th>
                <th scope="col">Тікети</th>
                <th scope="col">Відповіді</th>
                <th scope="col">Перші відповіді</th>
                <th scope="col">Закриті ним</th>
                <th scope="col">Сер. перша відповідь</th>
                <th scope="col">Середня оцінка</th>
            </tr>
            </x-slot:head>
            
            @forelse($byManager as $row)
                <tr>
                    <td data-label="Відповідальний" class="fw-semibold">
                        {{ $row['name'] }}
                        @if(! empty($row['is_unverified']))
                            <span class="badge rounded-pill text-bg-warning ms-2">не верифіковано</span>
                        @endif
                    </td>
                    <td data-label="Telegram">{{ $row['telegram'] ?? __('portal.empty') }}</td>
                    <td data-label="Напрямки">{{ $row['topics'] }}</td>
                    <td data-label="Тікети">{{ $row['tickets'] }}</td>
                    <td data-label="Відповіді">{{ $row['replies'] }}</td>
                    <td data-label="Перші відповіді">{{ $row['first_responses'] }}</td>
                    <td data-label="Закриті ним">{{ $row['closed'] }}</td>
                    <td data-label="Сер. перша відповідь">{{ $row['avg_first_response'] }}</td>
                    <td data-label="Середня оцінка">{{ $row['avg_rating'] }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="support-analytics-subtle">{{ __('portal.empty') }}</td></tr>
            @endforelse
            
        </x-ui.table>
</div>
<script id="support-analytics-data" type="application/json">@json($chartData)</script>
</div>
@endsection
