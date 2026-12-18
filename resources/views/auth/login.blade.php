@extends('layouts.konser')

@section('title', 'Masuk | ' . config('konser.name'))

@section('content')
    <form class="ticket" method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="ticket-main">
            <h2>Masuk</h2>
            <p class="lead">Masuk ke akunmu untuk memesan dan mengelola tiket.</p>

            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="email" required autofocus
                       value="{{ old('email') }}"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email') <p class="error" id="email-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                @error('password') <p class="error" id="password-error">{{ $message }}</p> @enderror
            </div>

            <label class="check">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                Ingat saya di perangkat ini
            </label>
        </div>

        <div class="ticket-stub">
            <button type="submit" class="btn">Masuk</button>
            @error('google') <p class="error" role="alert">{{ $message }}</p> @enderror
            @include('auth.partials.google-button')
            <p class="switch-link">Belum punya akun? <a href="{{ route('signup') }}">Daftar akun</a></p>
        </div>
    </form>
@endsection
