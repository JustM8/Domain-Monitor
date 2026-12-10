@extends('layouts.app')

@section('guest_brand', 'Smarto Access')

@section('guest_meta')
    <meta name="robots" content="noindex">
@endsection

@section('guest_actions')
    <span class="guest-badge">
        <i class="bi bi-shield-check" aria-hidden="true"></i>
        {{ __('portal.guest_badge') }}
    </span>
@endsection

@push('styles')
    <style>
        .landing-main { padding-block: clamp(1.75rem, 5vw, 4.75rem); }
        .landing-grid { display: grid; gap: clamp(1.75rem, 4vw, 4rem); }
        .landing-title { max-width: 24ch; font-size: clamp(2rem, 4vw, 3.625rem); line-height: 1.1; letter-spacing: -.04em; }
        .landing-description { max-width: 54ch; }
        .landing-feature { display: grid; grid-template-columns: 2.5rem minmax(0, 1fr); gap: .875rem; }
        .landing-feature + .landing-feature { border-top: 1px solid var(--bs-border-color); padding-top: 1rem; margin-top: 1rem; }
        .landing-feature-icon { display: grid; place-items: center; width: 2.5rem; height: 2.5rem; color: #1d4ed8; background: rgba(37, 99, 235, .1); border-radius: .75rem; font-size: 1.125rem; }
        .landing-footer { color: var(--bs-secondary-color); border-top: 1px solid var(--bs-border-color); }
        .landing-footer a { color: inherit; text-underline-offset: .2em; }
        @media (min-width: 992px) {
            .landing-grid { grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); align-items: center; }
        }
    </style>
@endpush

@section('content')
    <main class="landing-main">
        <div class="landing-grid">
            <section aria-labelledby="landing-title">
                <p class="fw-semibold text-primary mb-3">{{ __('landing.subtitle') }}</p>
                <h1 id="landing-title" class="landing-title fw-bold mb-3">{{ __('landing.heading') }}</h1>
                <p class="landing-description lead text-secondary mb-4">{{ __('landing.description') }}</p>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('login') }}" class="btn btn-dark btn-lg rounded-pill px-4">
                        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>{{ __('portal.login') }}
                    </a>
                    @if(Route::has('register'))
                        <a href="{{ route('register') }}" class="btn btn-outline-primary btn-lg rounded-pill px-4">
                            <i class="bi bi-person-plus me-1" aria-hidden="true"></i>{{ __('landing.register') }}
                        </a>
                    @endif
                </div>
            </section>

            <section class="guest-card p-4 p-xl-5" aria-labelledby="landing-features">
                <h2 id="landing-features" class="h4 fw-bold mb-4">{{ __('landing.features_heading') }}</h2>
                <ul class="list-unstyled mb-0">
                    @foreach (['sites' => 'window-stack', 'monitoring' => 'activity', 'companies' => 'buildings', 'support' => 'headset', 'security' => 'shield-check'] as $feature => $icon)
                        <li class="landing-feature">
                            <span class="landing-feature-icon" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
                            <div>
                                <h3 class="h6 fw-bold mb-1">{{ __('landing.features.'.$feature.'.title') }}</h3>
                                <p class="text-secondary mb-0">{{ __('landing.features.'.$feature.'.description') }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </main>

    <footer class="landing-footer py-3 small">
        &copy; {{ now('Europe/Kyiv')->year }} Smarto Agency · <a href="{{ route('monitoring.info') }}">Monitoring Info</a>
    </footer>
@endsection
