@extends('layouts.portal')
@section('page_title', 'Telegram-вкладення')
@section('content')
<div class="adm-ui support-ui">
    <x-ui.page-header title="Не вдалося отримати вкладення" subtitle="Повідомлення та звернення залишилися без змін." />
    <div class="portal-card p-4">
        <p role="alert">{{ $reason }}</p>
        <a class="btn btn-primary" href="{{ route('portal.support.show', $ticket) }}">До звернення</a>
        <p class="portal-soft small mt-3 mb-0">Для недоступного старого файла може знадобитися повторне надсилання клієнтом.</p>
    </div>
</div>
@endsection
