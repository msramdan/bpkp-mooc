@php
    $toastMessage = null;
    $toastVariant = 'success';

    if (session('success')) {
        $toastMessage = session('success');
    } elseif (session('error')) {
        $toastMessage = session('error');
        $toastVariant = 'danger';
    } elseif (session('status') === 'profile-information-updated') {
        $toastMessage = __('Profile information updated successfully.');
    } elseif (session('status') === 'password-updated') {
        $toastMessage = __('Password updated successfully.');
    } elseif (session('status') && is_string(session('status'))) {
        $toastMessage = session('status');
    } elseif (isset($errors) && $errors->hasAny($activityKeys = ['berkas_file', 'video_file', 'media_file_id', 'question_count'])) {
        // Error dari modal aktivitas (modal tertutup setelah redirect, jadi tampil sebagai toast).
        $toastMessage = collect($activityKeys)->map(fn ($k) => $errors->first($k))->first(fn ($m) => $m !== '');
        $toastVariant = 'danger';
    }
@endphp

@if ($toastMessage)
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof BpkpBootstrapToast === 'undefined') {
                return;
            }
            BpkpBootstrapToast.show(@json($toastMessage), @json($toastVariant), @json(config('app.name')), {
                delay: 5500
            });
        });
    </script>
@endif

@include('partials.js.bpkp-swal-delete-confirm')
