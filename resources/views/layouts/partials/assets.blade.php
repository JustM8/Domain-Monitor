@if(!$monitoringUi)
    @include('layouts.partials.legacy-styles')
    <link rel="stylesheet" href="{{ asset('css/portal-ui.css') }}?v=20261016-stage1">
    <script src="{{ asset('js/portal-ui.js') }}?v=20261016-stage3" defer></script>
@endif
@vite(['resources/sass/app.scss', 'resources/js/app.js'])
