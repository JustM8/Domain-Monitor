@extends('layouts.portal')
@section('page_title', 'Мої компанії')
@section('content')
<div class="adm-ui support-ui">
<div class="portal-card p-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div>
            <h1 class="h4 mb-1">{{ $selectedEmployee ? ($selectedEmployee->id === auth()->id() ? 'Мої компанії' : 'Компанії співробітника') : 'Компанії підтримки' }}</h1>
            <div class="portal-soft small">@if($selectedEmployee){{ $selectedEmployee->displayName() }} · @endif Унікальних компаній: {{ $companies->total() }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('portal.support.index') }}">Звернення</a>
            @if($canBrowseAll)
                <a class="btn btn-sm btn-outline-primary" href="{{ route('portal.support.companies.index', ['scope' => 'mine']) }}">Мої компанії</a>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('portal.support.companies.index', ['scope' => 'all']) }}">Усі компанії</a>
                @if($selectedEmployee && in_array($selectedEmployee->role?->name, ['manager', 'pm'], true))
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('portal.users.show', $selectedEmployee) }}">Перегляд співробітника</a>
                @endif
            @endif
        </div>
    </div>
    <form method="GET" class="row g-2 mb-3">
        <input type="hidden" name="scope" value="{{ $scope }}">
        @if($canBrowseAll)
            <div class="col-12 col-lg-5">
                <label class="form-label small" for="company-employee">Співробітник</label>
                <select id="company-employee" class="form-select form-select-sm" name="user_id">
                    <option value="">{{ $scope === 'all' ? 'Усі співробітники / без призначень' : 'Мої призначення' }}</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}" @selected((string) request('user_id') === (string) $employee->id)>{{ $employee->displayName() }} · {{ $employee->role?->label }}{{ $employee->portalIsActive() ? '' : ' (неактивний)' }}</option>
                    @endforeach
                </select>
                @error('user_id')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
        @endif
        <div class="col-12 {{ $canBrowseAll ? 'col-lg-5' : 'col-lg-10' }}">
            <label class="form-label small" for="company-search">Назва компанії</label>
            <input id="company-search" type="search" class="form-control form-control-sm" name="search" value="{{ $search }}" maxlength="255" placeholder="Пошук компанії">
        </div>
        <div class="col-12 col-lg-2 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100">Показати</button></div>
    </form>
    
        <x-ui.table caption="Компанії підтримки" scroll-navigation region-id="support-support-company-table" table-class="" class="table align-middle support-directory support-company-table">
            <x-slot:head><tr><th scope="col">Компанія</th><th scope="col">Клієнти Support</th><th scope="col">{{ $selectedEmployee ? 'Напрями співробітника' : 'Напрями та відповідальні' }}</th><th scope="col">Дії</th></tr></x-slot:head>
            
                @forelse($companies as $company)
                    <tr>
                        <td data-label="Компанія" class="fw-semibold">{{ $company->name }}</td>
                        <td data-label="Клієнти Support">@include('portal.support.companies.clients')</td>
                        <td data-label="{{ $selectedEmployee ? 'Напрями співробітника' : 'Напрями та відповідальні' }}">@include('portal.support.companies.assignments', ['showPeople' => $canBrowseAll])</td>
                        <td data-label="Дії" class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('portal.support.companies.show', ['company' => $company->id] + $companyFilters + ['search' => $search]) }}">Перегляд</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="portal-soft">Компаній за цим вибором немає.</td></tr>
                @endforelse
            
        </x-ui.table>
    {{ $companies->links() }}
</div>
</div>
@endsection
