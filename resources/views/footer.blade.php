@php
    $branding = app(\App\Services\BrandingSettings::class);
    $footerText = $branding->get(\App\Services\BrandingSettings::KEY_FOOTER_TEXT);
    $tosUrl = $branding->get(\App\Services\BrandingSettings::KEY_TOS_URL);
    $privacyUrl = $branding->get(\App\Services\BrandingSettings::KEY_PRIVACY_URL);
@endphp
<footer class="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-2 text-xs text-gray-500 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            @if ($footerText)
                <span>{{ $footerText }}</span>
            @endif
            <a href="{{ route('help.index') }}" class="py-2 text-primary hover:underline">@lang('app.nav-help')</a>
            @if ($tosUrl)
                <a href="{{ $tosUrl }}" class="py-2 text-primary hover:underline" target="_blank" rel="noopener">@lang('app.nav-terms')</a>
            @endif
            @if ($privacyUrl)
                <a href="{{ $privacyUrl }}" class="py-2 text-primary hover:underline" target="_blank" rel="noopener">@lang('app.nav-privacy')</a>
            @endif
        </div>
    </div>
</footer>
