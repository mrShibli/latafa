@include('filament.admin.pwa-scripts')
@include('filament.admin.pwa-install')
@if ($authenticated ?? false)
    @include('filament.admin.bottom-tabs')
@endif
