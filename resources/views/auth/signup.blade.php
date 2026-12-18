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
                       aria-describedby="password-hint @error('password') password-error @enderror"
                       @error('password') aria-invalid="true" @enderror>
                <p class="hint" id="password-hint">Minimal 8 karakter.</p>
                @error('password') <p class="error" id="password-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Ulangi password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
        </div>

        <div class="ticket-stub">
            <button type="submit" class="btn">Buat akun</button>
            <p class="switch-link">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
        </div>
    </form>
@endsection
