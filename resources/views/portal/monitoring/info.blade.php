<!doctype html>
@php
    $locale = request()->query('lang') === 'en' ? 'en' : 'uk';
    $label = fn (string $key) => __('monitoring_http.info_'.$key, [], $locale);
    $email = trim((string) config('monitoring.info_contact'));
    $contact = filter_var($email, FILTER_VALIDATE_EMAIL)
        ? 'mailto:'.str_replace('%40', '@', rawurlencode($email))
        : null;
@endphp
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Smarto Monitoring | Smarto Agency</title>
    <style>
        :root { color-scheme: light; --ink: #211a16; --muted: #584c43; --paper: #faf7f2; --accent: #a2340d; --line: #d9cfc4; }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--paper); color: var(--ink); font: 1rem/1.55 system-ui, sans-serif; }
        .wrap { width: min(52rem, 100% - clamp(2rem, 8vw, 7rem)); margin-inline: auto; }
        .masthead { display: flex; align-items: center; justify-content: space-between; gap: .5rem 1rem; flex-wrap: wrap; padding-block: 1.25rem; border-block-end: 1px solid var(--line); }
        .brand { font-weight: 750; }
        .language { display: flex; gap: .375rem; }
        .language a { display: inline-flex; align-items: center; min-block-size: 2.75rem; padding-inline: .75rem; text-decoration: none; }
        .language a[aria-current] { background: var(--ink); color: #fff; }
        a { color: var(--accent); text-underline-offset: .2em; }
        a:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; }
        main { padding-block: clamp(2.5rem, 8vw, 6rem); }
        h1 { max-width: 12ch; margin: 0; font-size: clamp(2.5rem, 8vw, 5.5rem); line-height: 1; letter-spacing: -.055em; }
        .lead { max-width: 55ch; margin: 1.25rem 0 2rem; color: var(--muted); font-size: clamp(1rem, 2.5vw, 1.25rem); }
        dl { margin: 0; border-block-start: 3px solid #e45c27; }
        dl div { display: grid; grid-template-columns: minmax(8rem, 1fr) minmax(0, 3fr); gap: .4rem 1rem; padding-block: .95rem; border-block-end: 1px solid var(--line); }
        dt { font-weight: 700; }
        dd { margin: 0; }
        code, .contact a { overflow-wrap: anywhere; }
        code { font-size: .925rem; }
        .contact { margin-block-start: 2rem; }
        .contact h2 { margin: 0; font-size: 1.125rem; }
        .contact p { margin-block: .4rem; color: var(--muted); }
        @media (max-width: 32rem) {
            dl div { grid-template-columns: minmax(0, 1fr); }
        }
    </style>
</head>
<body>
    <header class="wrap masthead">
        <span class="brand">Smarto Agency</span>
        <nav class="language" aria-label="{{ $label('language') }}">
            <a href="{{ route('monitoring.info', [], false) }}" lang="uk" hreflang="uk" @if($locale === 'uk') aria-current="page" @endif>Українська</a>
            <a href="{{ route('monitoring.info', ['lang' => 'en'], false) }}" lang="en" hreflang="en" @if($locale === 'en') aria-current="page" @endif>English</a>
        </nav>
    </header>
    <main class="wrap">
        <h1>Smarto Monitoring</h1>
        <p class="lead">{{ $label('description') }}</p>
        <dl>
            <div><dt>{{ $label('check_type') }}</dt><dd>HTTP/HTTPS</dd></div>
            <div><dt>User-Agent</dt><dd><code>{{ \App\Modules\Monitoring\Services\HttpProbe::USER_AGENT }}</code></dd></div>
        </dl>
        @if($contact)
            <section class="contact" aria-labelledby="contact-title">
                <h2 id="contact-title">{{ $label('contact') }}</h2>
                <p>{{ $label('contact_description') }}</p>
                <a href="{{ $contact }}">{{ $email }}</a>
            </section>
        @endif
    </main>
</body>
</html>
