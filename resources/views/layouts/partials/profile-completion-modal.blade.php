{{-- Pop up wajib: peserta memperbarui data profil sebelum beraktivitas (login pertama / data wajib kosong). --}}
@php
    /** @var \App\Models\User $pcUser */
    $pcUser = auth()->user();
    $pcMissing = $pcUser->missingProfileFields();
    $pcErrors = $errors->getBag('profileCompletion');
    $pcVal = fn (string $field) => old($field, $pcUser->{$field});
    $pcInvalid = fn (string $field) => $pcErrors->has($field) || ($pcErrors->isEmpty() && array_key_exists($field, $pcMissing)) ? 'is-invalid' : '';
    $pangkatOptions = [
        'Juru Muda (I/a)', 'Juru Muda Tingkat I (I/b)', 'Juru (I/c)', 'Juru Tingkat I (I/d)',
        'Pengatur Muda (II/a)', 'Pengatur Muda Tingkat I (II/b)', 'Pengatur (II/c)', 'Pengatur Tingkat I (II/d)',
        'Penata Muda (III/a)', 'Penata Muda Tingkat I (III/b)', 'Penata (III/c)', 'Penata Tingkat I (III/d)',
        'Pembina (IV/a)', 'Pembina Tingkat I (IV/b)', 'Pembina Utama Muda (IV/c)', 'Pembina Utama Madya (IV/d)', 'Pembina Utama (IV/e)',
        'PPPK',
    ];
@endphp
<div class="modal fade profile-complete-modal" id="profileCompleteModal" tabindex="-1" role="dialog" aria-modal="true"
    aria-labelledby="profileCompleteTitle" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <form method="POST" action="{{ route('profile.complete') }}" class="modal-content" novalidate>
            @csrf
            <div class="modal-header profile-complete-modal__head border-0 pb-0">
                <div class="d-flex align-items-start gap-3">
                    <span class="profile-complete-modal__icon" aria-hidden="true"><i class="ri-user-settings-line"></i></span>
                    <div>
                        <h2 class="modal-title fs-17 fw-semibold mb-1" id="profileCompleteTitle">{{ __('Perbarui data profil Anda') }}</h2>
                        <p class="text-muted fs-13 mb-0">
                            {{ __('Sebelum mulai belajar, mohon pastikan data di bawah ini benar. Data ini digunakan untuk sertifikat dan laporan diklat.') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="modal-body pt-3">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="badge {{ $pcUser->isEksternal() ? 'bg-warning-transparent' : 'bg-primary-transparent' }}">
                        {{ __('Peserta :tipe', ['tipe' => $pcUser->tipePesertaLabel()]) }}
                    </span>
                    @if ($pcMissing !== [] && $pcErrors->isEmpty())
                        <span class="text-muted fs-12">{{ __(':n data masih kosong', ['n' => count($pcMissing)]) }}</span>
                    @endif
                </div>

                @if ($pcErrors->any())
                    <div class="alert alert-danger py-2 fs-13" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($pcErrors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row gy-3">
                    <div class="col-12">
                        <label for="pc-name" class="form-label">{{ __('Nama lengkap') }} <span class="text-danger">*</span></label>
                        <input type="text" id="pc-name" name="name" maxlength="255" required autocomplete="name"
                            class="form-control {{ $pcInvalid('name') }}" value="{{ $pcVal('name') }}"
                            placeholder="{{ __('Nama beserta gelar, sesuai yang akan tercetak di sertifikat') }}">
                    </div>

                    @unless ($pcUser->isEksternal())
                        <div class="col-md-6">
                            <label for="pc-nip" class="form-label">NIP <span class="text-danger">*</span></label>
                            <input type="text" id="pc-nip" name="nip" maxlength="18" inputmode="numeric" pattern="\d{18}" required
                                class="form-control {{ $pcInvalid('nip') }}" value="{{ $pcVal('nip') }}" placeholder="{{ __('18 digit') }}">
                        </div>
                        <div class="col-md-6">
                            <label for="pc-pangkat" class="form-label">{{ __('Pangkat / golongan') }} <span class="text-danger">*</span></label>
                            <input type="text" id="pc-pangkat" name="pangkat_golongan" maxlength="255" required list="pc-pangkat-list"
                                class="form-control {{ $pcInvalid('pangkat_golongan') }}" value="{{ $pcVal('pangkat_golongan') }}"
                                placeholder="{{ __('Pilih atau ketik') }}">
                            <datalist id="pc-pangkat-list">
                                @foreach ($pangkatOptions as $option)
                                    <option value="{{ $option }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                    @endunless

                    <div class="col-md-6">
                        <label for="pc-jabatan" class="form-label">{{ __('Jabatan') }} <span class="text-danger">*</span></label>
                        <input type="text" id="pc-jabatan" name="jabatan" maxlength="255" required autocomplete="organization-title"
                            class="form-control {{ $pcInvalid('jabatan') }}" value="{{ $pcVal('jabatan') }}"
                            placeholder="{{ __('Contoh: Auditor Ahli Pertama') }}">
                    </div>

                    @if ($pcUser->isEksternal())
                        <div class="col-md-6">
                            <label for="pc-instansi" class="form-label">{{ __('Instansi / organisasi') }} <span class="text-danger">*</span></label>
                            <input type="text" id="pc-instansi" name="instansi" maxlength="255" required autocomplete="organization"
                                class="form-control {{ $pcInvalid('instansi') }}" value="{{ $pcVal('instansi') }}">
                        </div>
                    @else
                        <div class="col-md-6">
                            <label for="pc-unit" class="form-label">{{ __('Unit organisasi') }} <span class="text-danger">*</span></label>
                            <input type="text" id="pc-unit" name="unit_organisasi" maxlength="255" required autocomplete="organization"
                                class="form-control {{ $pcInvalid('unit_organisasi') }}" value="{{ $pcVal('unit_organisasi') }}"
                                placeholder="{{ __('Contoh: Inspektorat Kota Bandung') }}">
                        </div>
                    @endif

                    <div class="col-md-6">
                        <label for="pc-email" class="form-label">{{ __('Email') }} <span class="text-danger">*</span></label>
                        <input type="email" id="pc-email" name="email" maxlength="255" required autocomplete="email"
                            class="form-control {{ $pcInvalid('email') }}" value="{{ $pcVal('email') }}">
                    </div>
                    <div class="col-md-6">
                        <label for="pc-phone" class="form-label">{{ __('Nomor WhatsApp') }} <span class="text-danger">*</span></label>
                        <input type="tel" id="pc-phone" name="phone" maxlength="20" inputmode="tel" required autocomplete="tel"
                            class="form-control {{ $pcInvalid('phone') }}" value="{{ $pcVal('phone') }}" placeholder="081234567890">
                        <div class="form-text">{{ __('Untuk informasi kursus dan pembelian.') }}</div>
                    </div>
                </div>
            </div>

            <div class="modal-footer profile-complete-modal__foot">
                <button type="submit" form="profileCompleteLogout" class="btn btn-outline-secondary">
                    <i class="ri-logout-box-r-line me-1" aria-hidden="true"></i>{{ __('Keluar') }}
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="ri-save-3-line me-1" aria-hidden="true"></i>{{ __('Simpan & lanjutkan') }}
                </button>
            </div>
        </form>
    </div>
</div>
<form id="profileCompleteLogout" method="POST" action="{{ route('logout') }}" class="d-none">@csrf</form>

<style>
    .profile-complete-modal__icon {
        display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto;
        width: 2.75rem; height: 2.75rem; border-radius: 0.75rem; font-size: 1.35rem;
        color: var(--primary-color); background: rgba(var(--primary-rgb), 0.12);
    }
    .profile-complete-modal .modal-content { border-radius: 1rem; }
    .profile-complete-modal__foot { justify-content: space-between; }
    /* Tombol mengambang (AI Assistant) jangan menutupi pop up wajib ini. */
    body.profile-update-required .ai-launcher { display: none !important; }
    @media (max-width: 575.98px) {
        .profile-complete-modal .modal-content { border-radius: 0; }
        .profile-complete-modal__foot .btn { flex: 1 1 0; }
    }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var el = document.getElementById('profileCompleteModal');
        if (el && window.bootstrap) {
            document.body.classList.add('profile-update-required');
            bootstrap.Modal.getOrCreateInstance(el).show();
        }
    });
</script>
