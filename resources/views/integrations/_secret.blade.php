{{-- Input rahasia: nilai lama tidak pernah dikirim ke browser. --}}
@php $masked = $setting->maskedCredential($key); @endphp
<div class="mb-3">
    <label class="form-label" for="cred-{{ $key }}">{{ $label }}</label>
    <div class="input-group">
        <span class="input-group-text"><i class="{{ $icon ?? 'ri-key-2-line' }}"></i></span>
        <input type="password" class="form-control @error('credentials.'.$key) is-invalid @enderror" id="cred-{{ $key }}" name="credentials[{{ $key }}]"
            autocomplete="new-password" spellcheck="false" maxlength="500"
            placeholder="{{ $masked ? __('Kosongkan bila tidak diubah') : ($placeholder ?? '') }}">
        <button class="btn btn-light" type="button" data-reveal="#cred-{{ $key }}" aria-label="{{ __('Tampilkan') }}"><i class="ri-eye-line"></i></button>
        @error('credentials.'.$key) <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="mt-1">
        @if ($masked)
            <span class="secret-saved"><i class="ri-lock-2-line"></i>{{ __('Tersimpan') }} <code>{{ $masked }}</code></span>
            <label class="secret-clear"><input type="checkbox" class="form-check-input mt-0" name="clear[]" value="{{ $key }}">{{ __('hapus') }}</label>
        @elseif (! empty($help))
            <span class="form-text">{{ $help }}</span>
        @endif
    </div>
</div>
