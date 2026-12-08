@extends('layouts.portal')
@section('page_title', 'Перегляд користувача')
@section('content')
<div class="portal-card p-4 mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div><h2 class="h5 mb-1">{{ $user->displayName() }}</h2><div class="portal-soft small">Перегляд користувача</div></div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="{{ route('portal.users.index') }}">До користувачів</a>
            @can('users.write')<a class="btn btn-sm btn-outline-primary" href="{{ route('portal.users.edit', $user) }}">Редагувати</a>@endcan
        </div>
    </div>
    <dl class="row g-3 mb-0">
        <div class="col-12 col-md-4"><dt class="portal-soft small">Email</dt><dd class="mb-0 text-break">{{ $user->email }}</dd></div>
        <div class="col-6 col-md-2"><dt class="portal-soft small">Роль</dt><dd class="mb-0">{{ $user->role?->label ?? 'Не призначено' }}</dd></div>
        <div class="col-6 col-md-3">
            <dt class="portal-soft small">Статус</dt>
            <dd class="mb-0">{{ $user->is_active ? 'Активний' : 'Вимкнений' }} · {{ ['active' => 'Погоджено', 'pending' => 'Очікує погодження', 'blocked' => 'Заблоковано'][$user->approval_status] ?? $user->approval_status }}</dd>
        </div>
        <div class="col-12 col-md-3"><dt class="portal-soft small">Унікальних компаній</dt><dd class="mb-0 fw-semibold">{{ $companies->total() }}</dd></div>
    </dl>
</div>
<div class="portal-card p-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <h3 class="h6 mb-0">Закріплені компанії та напрями</h3>
        @if(in_array($user->role?->name, ['manager', 'pm'], true))
            <a class="btn btn-sm btn-outline-primary" href="{{ route('portal.support.companies.index', ['user_id' => $user->id]) }}">Компанії у Support</a>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Компанія</th><th>Напрями відповідальності співробітника</th><th></th></tr></thead>
            <tbody>
                @forelse($companies as $company)
                    <tr>
                        <td class="fw-semibold">{{ $company->name }}</td>
                        <td>@include('portal.support.companies.assignments', ['showPeople' => false])</td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('portal.support.companies.show', ['company' => $company->id, 'user_id' => $user->id]) }}">Перегляд компанії</a></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="portal-soft">Немає закріплених компаній.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $companies->links() }}
</div>
@endsection