@extends('layouts.app')

@section('title', __('WA Gateway'))

@push('css')
    <link href="{{ asset('backend/assets/css/commerce.css') }}?v={{ @filemtime(public_path('backend/assets/css/commerce.css')) }}" rel="stylesheet">
@endpush

@section('content')
    @php
        $opt = fn ($k) => old('options.'.$k, $setting->option($k));
        $tz = \App\Http\Controllers\FinancialReportController::TZ;
        $sample = [
            '{nama}' => auth()->user()->name, '{kursus}' => 'Audit Kinerja Sektor Publik', '{invoice}' => 'MOOC-'.now()->format('ymd').'-AB12CD',
            '{nominal}' => 'Rp 250.000', '{tanggal}' => now($tz)->translatedFormat('d F Y, H:i'), '{link}' => url('/peserta/kursus/…'), '{aplikasi}' => config('app.name'),
        ];
    @endphp

    <div class="my-4 page-header-breadcrumb">
        <h1 class="page-title fw-medium fs-18 mb-2">{{ __('WA Gateway') }}</h1>
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
            <li class="breadcrumb-item">{{ __('Integrasi') }}</li>
            <li class="breadcrumb-item active" aria-current="page">{{ __('WA Gateway') }}</li>
        </ol>
    </div>

    @include('integrations._hero', [
        'icon' => 'ri-whatsapp-line',
        'title' => __('WA Gateway'),
        'subtitle' => __('Notifikasi WhatsApp otomatis ke peserta setelah pembelian kursus lunas.'),
    ])

    <div class="gw-stats">
        <div class="gw-stat" style="--c: var(--cm-green)"><span class="gw-stat__icon"><i class="ri-send-plane-line"></i></span>
            <div class="min-w-0"><strong>{{ (int) ($stats['sent'] ?? 0) }}</strong><span>{{ __('Terkirim (30 hari)') }}</span></div></div>
        <div class="gw-stat" style="--c: var(--cm-red)"><span class="gw-stat__icon"><i class="ri-error-warning-line"></i></span>
            <div class="min-w-0"><strong>{{ (int) ($stats['failed'] ?? 0) }}</strong><span>{{ __('Gagal') }}</span></div></div>
        <div class="gw-stat" style="--c: var(--cm-slate)"><span class="gw-stat__icon"><i class="ri-skip-forward-line"></i></span>
            <div class="min-w-0"><strong>{{ (int) ($stats['skipped'] ?? 0) }}</strong><span>{{ __('Dilewati (nonaktif / tanpa nomor)') }}</span></div></div>
    </div>

    <div class="gw-layout">
        <form method="post" action="{{ route('integrations.update', 'whatsapp') }}" id="gwForm" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="is_enabled" value="{{ $setting->is_enabled ? 1 : 0 }}">

            <section class="gw-section">
                <div class="gw-section__head">
                    <span class="gw-section__icon"><i class="ri-route-line"></i></span>
                    <div><h3 class="gw-section__title">{{ __('Mode koneksi') }}</h3><p class="gw-section__hint">{{ __('Mode Simulasi hanya menulis pesan ke log aplikasi, tidak benar-benar mengirim.') }}</p></div>
                </div>
                <div class="mode-seg" role="radiogroup" aria-label="{{ __('Mode') }}">
                    @foreach (['simulator' => ['ri-flask-line', __('Pesan dicatat, tidak dikirim.')], 'sandbox' => ['ri-test-tube-line', __('Nomor uji / device cadangan.')], 'production' => ['ri-shield-check-line', __('Kirim ke peserta sungguhan.')]] as $mode => [$ic, $desc])
                        <label>
                            <input type="radio" name="mode" value="{{ $mode }}" @checked(old('mode', $setting->mode) === $mode)>
                            <strong><i class="{{ $ic }}"></i>{{ \Illuminate\Support\Str::before(\App\Models\IntegrationSetting::MODES[$mode], ' (') }}</strong>
                            <small>{{ $desc }}</small>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="gw-section" data-live-only>
                <div class="gw-section__head">
                    <span class="gw-section__icon"><i class="ri-plug-line"></i></span>
                    <div><h3 class="gw-section__title">{{ __('Koneksi API') }}</h3><p class="gw-section__hint">{{ __('Cocok untuk Fonnte, Wablas, Woowa, Qontak, dsb. — sesuaikan nama header & field.') }}</p></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label" for="provider">{{ __('Nama penyedia') }}</label>
                        <input type="text" class="form-control @error('provider') is-invalid @enderror" id="provider" name="provider" maxlength="60" value="{{ old('provider', $setting->provider) }}" placeholder="Fonnte, Wablas…">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label" for="base_url">{{ __('URL kirim pesan') }}</label>
                        <input type="url" class="form-control @error('base_url') is-invalid @enderror" id="base_url" name="base_url" maxlength="500" value="{{ old('base_url', $setting->base_url) }}" placeholder="https://api.penyedia.id">
                        @error('base_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">@include('integrations._secret', ['key' => 'token', 'label' => __('Token / API key'), 'help' => __('Disimpan terenkripsi.')])</div>
                    <div class="col-md-6">
                        <label class="form-label" for="send_path">{{ __('Path endpoint (opsional)') }}</label>
                        <input type="text" class="form-control cm-mono @error('options.send_path') is-invalid @enderror" id="send_path" name="options[send_path]" value="{{ $opt('send_path') }}" placeholder="/send">
                        @error('options.send_path') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <details class="mt-1">
                    <summary class="small fw-bold" style="cursor:pointer;color:var(--cm-navy)">{{ __('Format request (lanjutan)') }}</summary>
                    <div class="row g-3 mt-1">
                        @foreach (['auth_header' => __('Nama header token'), 'auth_prefix' => __('Awalan token'), 'phone_field' => __('Field nomor tujuan'), 'message_field' => __('Field isi pesan'), 'sender' => __('Pengirim / device (opsional)')] as $k => $label)
                            <div class="col-md-4 col-6">
                                <label class="form-label" for="opt-{{ $k }}">{{ $label }}</label>
                                <input type="text" class="form-control cm-mono @error('options.'.$k) is-invalid @enderror" id="opt-{{ $k }}" name="options[{{ $k }}]" value="{{ $opt($k) }}">
                                @error('options.'.$k) <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        @endforeach
                    </div>
                    <div class="form-text">{{ __('Contoh Fonnte: header "Authorization", awalan kosong, field "target" & "message".') }}</div>
                </details>
            </section>

            <section class="gw-section">
                <div class="gw-section__head">
                    <span class="gw-section__icon"><i class="ri-chat-smile-2-line"></i></span>
                    <div><h3 class="gw-section__title">{{ __('Pesan pembelian berhasil') }}</h3><p class="gw-section__hint">{{ __('Klik variabel untuk menyisipkan. *teks* = tebal di WhatsApp.') }}</p></div>
                </div>
                <div class="row g-3">
                    <div class="col-lg-7">
                        <div class="ph-chips">
                            @foreach ($placeholders as $ph)
                                <button type="button" data-insert="{{ $ph }}">{{ $ph }}</button>
                            @endforeach
                        </div>
                        <textarea class="form-control @error('options.template_paid') is-invalid @enderror" name="options[template_paid]" id="tplPaid" rows="12" maxlength="2000">{{ $opt('template_paid') }}</textarea>
                        @error('options.template_paid') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-lg-5">
                        <div class="form-label">{{ __('Pratinjau') }}</div>
                        <div class="wa-preview"><div class="wa-bubble" id="tplPreview"></div></div>
                    </div>
                </div>
            </section>

            <div class="gw-savebar">
                <a href="{{ route('wa-gateways.index') }}" class="btn btn-light">{{ __('Batal') }}</a>
                <button type="submit" class="btn btn-primary btn-wave"><i class="ri-save-3-line me-1"></i>{{ __('Simpan pengaturan') }}</button>
            </div>
        </form>

        <aside class="gw-side">
            <section class="gw-section">
                <div class="gw-section__head mb-2">
                    <span class="gw-section__icon"><i class="ri-send-plane-2-line"></i></span>
                    <div><h3 class="gw-section__title">{{ __('Kirim pesan uji') }}</h3><p class="gw-section__hint">{{ __('Memakai pengaturan yang sudah disimpan, walau gateway nonaktif.') }}</p></div>
                </div>
                <form method="post" action="{{ route('wa-gateways.test') }}">
                    @csrf
                    <div class="input-group">
                        <input type="tel" name="test_phone" class="form-control @error('test_phone') is-invalid @enderror" placeholder="0812…" value="{{ old('test_phone', auth()->user()->phone ? '0'.substr(auth()->user()->phone, 2) : '') }}" aria-label="{{ __('Nomor tujuan') }}" required>
                        <button type="submit" class="btn btn-success"><i class="ri-whatsapp-line"></i></button>
                        @error('test_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </form>
                @if ($setting->last_tested_at)
                    <div class="gw-test-result" style="--c: {{ $setting->last_test_ok ? 'var(--cm-green)' : 'var(--cm-red)' }}">
                        <i class="{{ $setting->last_test_ok ? 'ri-checkbox-circle-fill' : 'ri-close-circle-fill' }}"></i>
                        <div>{{ $setting->last_test_message }}<br><small class="cm-muted">{{ $setting->last_tested_at->timezone($tz)->translatedFormat('d M Y, H:i') }} WIB</small></div>
                    </div>
                @endif
            </section>
            <section class="gw-section">
                <h3 class="gw-section__title mb-2">{{ __('Log terbaru') }}</h3>
                @forelse ($recent as $log)
                    @if ($loop->first)<ul class="wa-log">@endif
                    @php $c = ['sent' => 'var(--cm-green)', 'failed' => 'var(--cm-red)', 'skipped' => 'var(--cm-slate)'][$log->status] ?? 'var(--cm-slate)'; @endphp
                    <li>
                        <span class="wa-log__dot" style="--c: {{ $c }}"><i class="{{ ['sent' => 'ri-check-double-line', 'failed' => 'ri-close-line', 'skipped' => 'ri-skip-forward-line'][$log->status] ?? 'ri-question-line' }}"></i></span>
                        <div class="min-w-0">
                            <strong>{{ $log->phone ?: '—' }}</strong> · {{ $log->statusLabel() }}
                            <small>{{ $log->event === 'test' ? __('Pesan uji') : __('Pembelian lunas') }} · {{ $log->created_at->timezone($tz)->diffForHumans() }}</small>
                            @if ($log->error)<small class="text-truncate" title="{{ $log->error }}">{{ $log->error }}</small>@endif
                        </div>
                    </li>
                    @if ($loop->last)</ul>@endif
                @empty
                    <p class="cm-muted small mb-0">{{ __('Belum ada pesan.') }}</p>
                @endforelse
            </section>
        </aside>
    </div>
@endsection

@include('integrations._scripts')

@push('scripts')
    <script>
        (function () {
            const tpl = document.getElementById('tplPaid');
            const out = document.getElementById('tplPreview');
            const sample = @json($sample);
            const esc = function (s) { return s.replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); };
            const render = function () {
                let text = tpl.value;
                Object.keys(sample).forEach(function (k) { text = text.split(k).join(sample[k]); });
                const time = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                out.innerHTML = esc(text).replace(/\*([^*\n]+)\*/g, '<strong>$1</strong>').replace(/_([^_\n]+)_/g, '<em>$1</em>') + '<time>' + time + '</time>';
            };
            tpl.addEventListener('input', render);
            document.querySelectorAll('[data-insert]').forEach(function (b) {
                b.addEventListener('click', function () {
                    const s = tpl.selectionStart ?? tpl.value.length, e = tpl.selectionEnd ?? s;
                    tpl.setRangeText(b.dataset.insert, s, e, 'end');
                    tpl.focus(); render();
                });
            });
            render();
        })();
    </script>
@endpush
