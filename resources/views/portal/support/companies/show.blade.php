@extends('layouts.portal')
@section('page_title', 'Перегляд компанії')
@section('content')
<div class="adm-ui support-ui">
<div class="portal-card p-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h4 mb-1">{{ $company->name }}</h1>
            <div class="portal-soft small">Перегляд компанії підтримки@if($selectedEmployee) · {{ $selectedEmployee->displayName() }}@endif</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('portal.support.companies.index', $companyFilters + ['search' => request('search')]) }}">До списку компаній</a>
            @can('companies.assign')<a class="btn btn-sm btn-outline-primary" href="{{ route('portal.companies.edit', $company) }}">Призначення у Companies</a>@endcan
        </div>
    </div>
    <div class="row g-3 support-company-details">
        <div class="col-12 col-lg-6">
            <h3 class="h6 mb-3">{{ $canBrowseAll ? 'Напрями та відповідальні' : 'Мої напрями відповідальності' }}</h3>
            @include('portal.support.companies.assignments', ['showPeople' => $canBrowseAll])
        </div>
        <div class="col-12 col-lg-6">
            <h3 class="h6 mb-3">Клієнти Support</h3>
            @include('portal.support.companies.clients')
            <p class="portal-soft small mt-3 mb-0">Показано лише клієнтів із прямим зв’язком із цією компанією.</p>
        </div>
    </div>
</div>
</div>
@endsection