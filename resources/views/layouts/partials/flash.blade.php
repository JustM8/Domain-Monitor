@php
$portalFlashMessages = collect([
    ['type'=>'success','message'=>session('success')], ['type'=>'danger','message'=>session('error')],
    ['type'=>'warning','message'=>session('warning')], ['type'=>'info','message'=>session('info')],
])->filter(fn($item)=>filled($item['message']))->values();
if(!$monitoringUi && $errors->any()) $portalFlashMessages->push(['type'=>'danger','message'=>$errors->first()]);
@endphp
@if($monitoringUi)<div class="monitoring-ui"><x-ui.validation-summary /></div>@endif
@if($portalFlashMessages->isNotEmpty())
<div class="portal-toast-stack position-fixed bottom-0 end-0 p-3" style="z-index:1080">
    @foreach($portalFlashMessages as $message)
    <div class="toast align-items-center border-0 shadow-sm text-bg-{{ $message['type'] }}" role="{{ $message['type']==='danger' ? 'alert' : 'status' }}" aria-live="{{ $message['type']==='danger' ? 'assertive' : 'polite' }}" aria-atomic="true" data-bs-delay="6500" @if($monitoringUi) data-ui-toast @endif>
        <div class="d-flex"><div class="toast-body"><div class="fw-semibold small mb-1">{{ __('portal.'.($message['type']==='danger' ? 'error' : $message['type'])) }}</div>
            @if($monitoringUi)@include('portal.monitoring.presentation-message',['message'=>$message['message']])@else{{ $message['message'] }}@endif
        </div><button type="button" class="btn-close {{ in_array($message['type'],['success','danger']) ? 'btn-close-white' : '' }} me-2 m-auto" data-bs-dismiss="toast" aria-label="{{ __('portal.shell.close') }}"></button></div>
    </div>
    @endforeach
</div>
@endif
