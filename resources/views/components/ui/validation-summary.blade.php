@props(['bag' => 'default', 'id' => 'portal-validation-summary', 'title' => null])
@aware(['messageView' => null])
@if($errors->getBag($bag)->any())
    <section {{ $attributes->class(['alert alert-danger portal-validation-summary']) }} data-ui-validation-summary role="alert" id="{{ $id }}" aria-labelledby="{{ $id }}-title" tabindex="-1">
        <h2 class="h6 mb-2" id="{{ $id }}-title">{{ $title ?? __('ui.validation_summary') }}</h2>
        <ul class="mb-0">
            @foreach($errors->getBag($bag)->all() as $validationMessage)
                <li>@if($messageView)@include($messageView, ['message' => $validationMessage])@else{{ $validationMessage }}@endif</li>
            @endforeach
        </ul>
    </section>
@endif
