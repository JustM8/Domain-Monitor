@props(['name', 'bag' => 'default'])
@aware(['messageView' => null])
@php
    $inputName = preg_replace('/\[\]$/', '', $name);
    $bareName = str_starts_with($inputName, 'config.') ? substr($inputName, 7) : $inputName;
    $aliases = array_unique([$inputName, $bareName, 'config.'.$bareName]);
    $fieldMessages = [];
    foreach ($errors->getBag($bag)->getMessages() as $errorKey => $messages) {
        foreach ($aliases as $alias) {
            if ($errorKey === $alias || str_starts_with($errorKey, $alias.'.')) {
                $fieldMessages = array_merge($fieldMessages, $messages);
                break;
            }
        }
    }
    $fieldMessages = array_values(array_unique($fieldMessages));
    $errorId = 'field-error-'.trim(preg_replace('/[^a-zA-Z0-9-]+/', '-', $inputName), '-');
@endphp
@if($fieldMessages)
    <div id="{{ $errorId }}" {{ $attributes->class(['invalid-feedback d-block portal-field-error']) }}>
        @foreach($fieldMessages as $fieldMessage)
            <div>@if($messageView)@include($messageView, ['message' => $fieldMessage])@else{{ $fieldMessage }}@endif</div>
        @endforeach
    </div>
@endif
