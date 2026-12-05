{{-- Kepala halaman gateway: identitas, status, tombol power on/off. --}}
@php
    $ready = $setting->isReady();
    $tz = \App\Http\Controllers\FinancialReportController::TZ;
@endphp
<div class="gw-hero">
    <span class="gw-hero__icon" aria-hidden="true"><i class="{{ $icon }}"></i></span>
    <div class="min-w-0">
        <h2 class="gw-hero__title">{{ $title }}</h2>
        <p class="gw-hero__sub">{{ $subtitle }}</p>
        <div class="gw-hero__chips">
            <span class="gw-chip"><i class="ri-route-line"></i>{{ \App\Models\IntegrationSetting::MODES[$setting->mode] ?? $setting->mode }}</span>
            @if ($setting->provider)
                <span class="gw-chip"><i class="ri-building-line"></i>{{ $setting->provider }}</span>
            @endif
            @if ($setting->is_enabled)
                <span class="gw-chip {{ $ready ? 'gw-chip--ok' : 'gw-chip--bad' }}"><i class="{{ $ready ? 'ri-checkbox-circle-line' : 'ri-error-warning-line' }}"></i>{{ $ready ? __('Siap dipakai') : __('Konfigurasi belum lengkap') }}</span>
            @endif
            @if ($setting->last_tested_at)
                <span class="gw-chip {{ $setting->last_test_ok ? 'gw-chip--ok' : 'gw-chip--bad' }}" title="{{ $setting->last_test_message }}">
                    <i class="ri-pulse-line"></i>{{ __('Uji terakhir') }} {{ $setting->last_tested_at->timezone($tz)->diffForHumans() }}
                </span>
            @endif
        </div>
    </div>
    <form method="post" action="{{ route('integrations.toggle', $setting->type) }}" class="gw-power">
        @csrf
        @method('PATCH')
        <button type="submit" role="switch" aria-checked="{{ $setting->is_enabled ? 'true' : 'false' }}" aria-label="{{ $setting->is_enabled ? __('Nonaktifkan') : __('Aktifkan') }} {{ $title }}"></button>
        <span>{{ $setting->is_enabled ? __('Aktif') : __('Nonaktif') }}</span>
    </form>
</div>
