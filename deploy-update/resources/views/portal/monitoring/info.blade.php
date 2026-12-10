<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('monitoring_http.info_title') }}</title>
    <style>
        :root { color-scheme: light dark; }
        body { font: 1rem/1.6 system-ui, sans-serif; margin: 0; padding: clamp(1.25rem, 5vw, 3rem); }
        main { max-width: 38rem; margin: 2rem auto; }
        h1 { line-height: 1.15; }
    </style>
</head>
<body>
    <main>
        <h1>{{ __('monitoring_http.info_title') }}</h1>
        <p>{{ __('monitoring_http.info_description') }}</p>
        @php
            $contact = trim((string) config('monitoring.info_contact'));
            $href = filter_var($contact, FILTER_VALIDATE_EMAIL) ? 'mailto:'.$contact
                : (filter_var($contact, FILTER_VALIDATE_URL) && str_starts_with($contact, 'https://')
                    && parse_url($contact, PHP_URL_USER) === null && parse_url($contact, PHP_URL_QUERY) === null
                    && parse_url($contact, PHP_URL_FRAGMENT) === null ? $contact : null);
        @endphp
        @if($href)<p><a href="{{ $href }}">{{ __('monitoring_http.info_contact') }}</a></p>@endif
    </main>
</body>
</html>
