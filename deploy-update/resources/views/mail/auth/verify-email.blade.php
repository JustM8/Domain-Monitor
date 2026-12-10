<x-mail::message>
# @lang('Hello!')

@foreach ($introLines as $line)
{{ $line }}

@endforeach
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>

@foreach ($outroLines as $line)
{{ $line }}

@endforeach
@lang('Regards'),<br>
{{ config('app.name') }}
</x-mail::message>
