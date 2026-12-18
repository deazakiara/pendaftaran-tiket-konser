@extends('layouts.konser')

@section('title', 'Tiket saya | ' . config('konser.name'))

@section('content')
    <div class="ticket">
        <div class="ticket-main">
            <h2>Tiket saya</h2>
            <p class="lead">Semua tiket yang kamu pesan dengan akun ini.</p>

            {{-- Isi daftar diperbarui otomatis (realtime) lewat /live/tiket-saya --}}
            <div id="live-tickets" data-live-tickets="{{ route('live.tickets') }}">
                @include('tickets.partials.list', ['registrations' => $registrations])
            </div>
        </div>

        <div class="ticket-stub">
            <a class="btn" href="{{ route('register.create') }}">Pesan tiket baru</a>
        </div>
    </div>
@endsection
