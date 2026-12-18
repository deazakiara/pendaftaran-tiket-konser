@extends('layouts.konser')

@section('title', 'Daftar akun | ' . config('konser.name'))

@section('content')
    <form class="ticket" method="POST" action="{{ route('signup.store') }}">
        @csrf

        <div class="ticket-main">
            <h2>Daftar akun</h2>
            <p class="lead">Buat akun dulu, setelah itu kamu bisa memesan, mengubah, dan membatalkan tiket.</p>

            <div class="field">
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" type="text" autocomplete="name" required autofocus
                       value="{{ old('name') }}"
                       @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name') <p class="error" id="name-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="email" required
                       value="{{ old('email') }}"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email') <p class="error" id="email-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required
                       aria-describedby="password-hint password-strength-label @error('password') password-error @enderror"
                       @error('password') aria-invalid="true" @enderror>

                {{-- Indikator kekuatan password: diisi oleh JavaScript di bawah --}}
                <div class="strength" id="password-strength" data-level="0">
                    <div class="strength-bar" aria-hidden="true"><span></span><span></span><span></span></div>
                    <p class="strength-label" id="password-strength-label" aria-live="polite"></p>
                </div>
                <p class="hint" id="password-hint">Minimal 8 karakter. Campur huruf besar, huruf kecil, angka, dan simbol supaya kuat.</p>
                @error('password') <p class="error" id="password-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Ulangi password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
        </div>

        <div class="ticket-stub">
            <button type="submit" class="btn">Kirim kode verifikasi</button>
            @include('auth.partials.google-button')
            <p class="switch-link">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    // ---------- Indikator kekuatan password ----------
    // Skor naik kalau password panjang dan memakai jenis karakter yang beragam.
    const passwordInput = document.getElementById('password');
    const strengthBox   = document.getElementById('password-strength');
    const strengthLabel = document.getElementById('password-strength-label');

    function passwordScore(pw) {
        let score = 0;
        if (pw.length >= 8)  score++;
        if (pw.length >= 12) score++;
        if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) score++;
        if (/[0-9]/.test(pw)) score++;
        if (/[^A-Za-z0-9]/.test(pw)) score++;
        return score;
    }

    function updateStrength() {
        const pw = passwordInput.value;
        let level = 0, text = '';

        if (pw.length === 0) {
            level = 0; text = '';
        } else if (pw.length < 8) {
            level = 1; text = 'Lemah: minimal 8 karakter';
        } else {
            const score = passwordScore(pw);
            if (score <= 2)      { level = 1; text = 'Lemah'; }
            else if (score <= 3) { level = 2; text = 'Sedang'; }
            else                 { level = 3; text = 'Kuat'; }
        }

        strengthBox.dataset.level = level;
        strengthLabel.textContent = text ? 'Kekuatan password: ' + text : '';
    }

    passwordInput.addEventListener('input', updateStrength);
    updateStrength();
</script>
@endpush
