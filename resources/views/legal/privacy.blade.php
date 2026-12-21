@extends('layouts.auth')

@section('title', __('Kebijakan Privasi') . ' | ' . config('app.brand_display'))

@push('css')
    <style>
        .privacy-doc { font-size: .9375rem; line-height: 1.7; color: var(--default-text-color, #334155); }
        .privacy-doc h2 { font-size: 1.05rem; font-weight: 600; margin: 1.75rem 0 .5rem; }
        .privacy-doc ul { padding-left: 1.2rem; margin-bottom: .75rem; }
        .privacy-doc li + li { margin-top: .25rem; }
        .privacy-doc__meta { font-size: .8125rem; color: var(--text-muted, #64748b); }
    </style>
@endpush

@section('content')
    <div class="container">
        <div class="row justify-content-center authentication authentication-basic py-4">
            <div class="col-xxl-7 col-xl-8 col-lg-9 col-md-11 col-12">
                <div class="position-relative z-3">
                    <div class="mb-3 text-center px-2">
                        <a href="{{ route('landing-page.index') }}" class="text-decoration-none d-inline-block text-white">
                            <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                                <i class="bi bi-mortarboard-fill fs-2 lh-1" aria-hidden="true"></i>
                                <span class="fw-bold fs-3 lh-sm">{{ config('app.brand_display') }}</span>
                            </div>
                        </a>
                    </div>

                    <article class="card custom-card my-4 border">
                        <div class="card-body p-4 p-sm-5 privacy-doc">
                            <h1 class="h4 fw-semibold mb-1">Kebijakan Privasi</h1>
                            <p class="privacy-doc__meta mb-4">MOOC BPKP — Pusat Pendidikan dan Pelatihan Pengawasan (Pusdiklatwas) BPKP · Berlaku sejak 22 Desember 2026</p>

                            <p>Kebijakan ini menjelaskan data pribadi apa yang dikumpulkan oleh aplikasi MOOC BPKP, untuk apa data itu digunakan, dan bagaimana data tersebut dilindungi.</p>

                            <h2>1. Data yang kami kumpulkan</h2>
                            <ul>
                                <li><strong>Data akun dan profil:</strong> nama, email, nomor WhatsApp, NIP, pangkat/golongan, jabatan, unit organisasi atau instansi.</li>
                                <li><strong>Data pembelajaran:</strong> kursus yang diikuti, progres materi, jawaban kuis/tugas, nilai, dan sertifikat.</li>
                                <li><strong>Masuk dengan Google:</strong> bila Anda memilih masuk dengan akun Google, kami hanya menerima nama, alamat email, status verifikasi email, dan ID akun Google Anda. Kami tidak mengakses kontak, berkas, atau data Google lainnya.</li>
                                <li><strong>Data teknis:</strong> alamat IP, jenis peramban, serta catatan aktivitas masuk/keluar untuk keamanan.</li>
                                <li><strong>Pembelian kursus berbayar:</strong> nomor invoice, nominal, dan status pembayaran. Data kartu atau rekening tidak disimpan oleh aplikasi ini.</li>
                            </ul>

                            <h2>2. Penggunaan data</h2>
                            <ul>
                                <li>Membuat dan mengelola akun serta memverifikasi identitas peserta.</li>
                                <li>Menyelenggarakan pembelajaran, mencatat progres, dan menerbitkan sertifikat.</li>
                                <li>Menyusun laporan diklat untuk kebutuhan internal BPKP dan instansi pembina.</li>
                                <li>Mengirim pemberitahuan terkait kursus dan pembayaran, termasuk melalui WhatsApp.</li>
                                <li>Menjaga keamanan aplikasi, misalnya mencegah akses oleh robot (Cloudflare Turnstile) dan mendeteksi penyalahgunaan.</li>
                            </ul>

                            <h2>3. Berbagi data</h2>
                            <p>Data pribadi tidak dijual dan tidak dibagikan untuk kepentingan iklan. Data hanya dibagikan seperlunya kepada:</p>
                            <ul>
                                <li>Unit kerja di lingkungan BPKP yang berwenang mengelola diklat;</li>
                                <li>Penyedia layanan pendukung yang bekerja atas nama kami (misalnya layanan verifikasi keamanan, pengiriman WhatsApp, dan pembayaran) sebatas yang dibutuhkan layanan tersebut;</li>
                                <li>Pihak lain bila diwajibkan oleh peraturan perundang-undangan.</li>
                            </ul>

                            <h2>4. Penyimpanan dan keamanan</h2>
                            <p>Data disimpan di server yang dikelola BPKP. Kata sandi disimpan dalam bentuk hash, kunci layanan pihak ketiga disimpan terenkripsi, dan akses ke fitur pengelolaan dibatasi sesuai peran. Data disimpan selama akun aktif dan selama diperlukan untuk keperluan administrasi diklat dan arsip sesuai ketentuan yang berlaku.</p>

                            <h2>5. Cookie</h2>
                            <p>Aplikasi menggunakan cookie yang diperlukan agar Anda tetap masuk dan untuk perlindungan formulir. Cloudflare Turnstile dapat menggunakan cookie atau sinyal peramban untuk membedakan manusia dan robot. Kami tidak menggunakan cookie iklan.</p>

                            <h2>6. Hak Anda</h2>
                            <p>Anda dapat melihat dan memperbarui data profil melalui menu profil. Untuk meminta salinan, koreksi, atau penghapusan data, serta mencabut tautan akun Google, hubungi kami melalui kontak di bawah.</p>

                            <h2>7. Kontak</h2>
                            <p class="mb-0">Pusdiklatwas BPKP — email <a href="mailto:elearning@bpkp.go.id">elearning@bpkp.go.id</a>, telepon/WhatsApp <a href="tel:082260707030">0822-6070-7030</a>.</p>

                            <hr class="my-4">
                            <div class="d-flex justify-content-between flex-wrap gap-2 fs-13">
                                <a href="{{ route('landing-page.index') }}"><i class="ri-arrow-left-line me-1" aria-hidden="true"></i>Beranda</a>
                                <a href="{{ route('login') }}">Masuk ke aplikasi</a>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </div>
@endsection
