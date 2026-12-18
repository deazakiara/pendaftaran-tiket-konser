{{-- Daftar tiket milik akun. Dipakai halaman "Tiket saya" dan dikirim ulang lewat /live/tiket-saya --}}
@if ($registrations->isEmpty())
    <p class="empty">Kamu belum punya tiket.</p>
@else
    <ul class="ticket-list">
        @foreach ($registrations as $registration)
            <li class="ticket-item" data-code="{{ $registration->ticket_code }}">
                <div class="ticket-item-head">
                    <a class="ticket-item-code" href="{{ route('register.success', $registration) }}">{{ $registration->ticket_code }}</a>
                    <strong>{{ $registration->totalRupiah() }}</strong>
                </div>
                <p class="ticket-item-meta">
                    {{ $registration->ticketLabel() }} · {{ $registration->quantity }} tiket · atas nama {{ $registration->name }}
                </p>

                <div class="ticket-actions">
                    <a class="btn btn-quiet btn-small" href="{{ route('tickets.edit', $registration) }}">Edit</a>

                    {{-- Form hapus: HTML hanya kenal GET/POST, jadi DELETE dikirim lewat @method --}}
                    <form method="POST" action="{{ route('tickets.destroy', $registration) }}"
                          onsubmit="return confirm('Batalkan tiket {{ $registration->ticket_code }}? Tindakan ini tidak bisa dibatalkan.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-small">Hapus</button>
                    </form>
                </div>
            </li>
        @endforeach
    </ul>
@endif
