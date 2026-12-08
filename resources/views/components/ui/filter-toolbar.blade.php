@props(['action' => null, 'method' => 'GET'])
@php($formMethod = strtoupper($method))
<form {{ $attributes->class(['adm-filter-toolbar'])->merge(['action' => $action, 'method' => $formMethod === 'GET' ? 'GET' : 'POST']) }}>@if($formMethod !== 'GET')@csrf @if($formMethod !== 'POST')@method($formMethod)@endif @endif{{ $slot }}</form>
