@extends('layouts.konser')

@section('title', 'Verifikasi email | ' . config('konser.name'))

@section('content')
    <div class="ticket">
        <form class="ticket-main" method="POST" action="{{ route('signup.verify.store') }}" id="verify-form">
            @csrf
            <h2>Cek email kamu</h2>
            <p class="lead">
                Kode 6 digit sudah dikirim ke <strong>{{ $email }}</strong>.
                Kode berlaku {{ $minutes }} menit. Kalau tidak ada di inbox, cek folder spam.
            </p>

            <div class="field">
                <label for="code">Kode verifikasi</label>
                <input id="code" name="code" type="text" class="code-input"
                       inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6"
                       required autofocus placeholder="••••••"
                       @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                @error('code') <p class="error" id="code-error">{{ $message }}</p> @enderror
            </div>
        </form>

        <div class="ticket-stub">
            <button type="submit" class="btn" form="verify-form">Verifikasi dan buat akun</button>

            <form method="POST" action="{{ route('signup.resend') }}">
                @csrf
                <button type="submit" class="btn btn-quiet">Kirim ulang kode</button>
            </form>

            <p class="switch-link">Salah email? <a href="{{ route('signup') }}">Daftar ulang</a></p>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Hanya terima angka di kolom kode
    const codeInput = document.getElementById('code');
    codeInput.addEventListener('input', () => {
        codeInput.value = codeInput.value.replace(/\D/g, '').slice(0, 6);
    });
</script>
@endpush
