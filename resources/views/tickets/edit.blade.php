@extends('layouts.konser')

@section('title', 'Edit tiket ' . $registration->ticket_code . ' | ' . config('konser.name'))

@section('content')
    @php
        $selectedType = old('ticket_type', $registration->ticket_type);
        $selectedQty  = (int) old('quantity', $registration->quantity);
        $initialTotal = ($tickets[$selectedType]['price'] ?? 0) * $selectedQty;
    @endphp

    {{-- data-live-ticket: memberi peringatan kalau tiket ini diubah/dihapus di perangkat lain --}}
    <form id="ticket-form" class="ticket" method="POST" action="{{ route('tickets.update', $registration) }}"
          data-live-ticket="{{ route('live.ticket', $registration) }}"
          data-live-mode="edit"
          data-updated-at="{{ $registration->updated_at?->toIso8601String() }}">
        @csrf
        @method('PUT') {{-- HTML hanya kenal GET/POST, jadi PUT dikirim lewat @method --}}

        <div class="ticket-main">
            <h2>Edit tiket {{ $registration->ticket_code }}</h2>
            <p class="lead">Kode tiket tidak berubah, jadi e-tiket yang sudah dikirim tetap berlaku.</p>

            <div class="field">
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" type="text" autocomplete="name" required
                       value="{{ old('name', $registration->name) }}"
                       @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name') <p class="error" id="name-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="email" required
                       value="{{ old('email', $registration->email) }}"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email') <p class="error" id="email-error">{{ $message }}</p> @enderror
            </div>

            <div class="field">
                <label for="phone">Nomor HP</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required
                       value="{{ old('phone', $registration->phone) }}"
                       @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                @error('phone') <p class="error" id="phone-error">{{ $message }}</p> @enderror
            </div>

            <fieldset class="field">
                <legend>Kategori tiket</legend>
                @include('partials.venue-map', ['tickets' => $tickets])
                <div class="option-list">
                    @foreach ($tickets as $key => $ticket)
                        <label class="option">
                            <input type="radio" name="ticket_type" value="{{ $key }}" required
                                   data-price="{{ $ticket['price'] }}"
                                   @checked($selectedType === $key)>
                            <span>
                                <span class="option-name">{{ $ticket['label'] }}</span>
                                <span class="option-note">{{ $ticket['note'] }}</span>
                            </span>
                            <span class="option-price">Rp {{ number_format($ticket['price'], 0, ',', '.') }}</span>
                        </label>
                    @endforeach
                </div>
                @error('ticket_type') <p class="error">{{ $message }}</p> @enderror
            </fieldset>

            <div class="field">
                <label for="quantity">Jumlah tiket</label>
                <select id="quantity" name="quantity" required>
                    @for ($i = 1; $i <= $maxPerOrder; $i++)
                        <option value="{{ $i }}" @selected($selectedQty === $i)>{{ $i }} tiket</option>
                    @endfor
                </select>
                @error('quantity') <p class="error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="ticket-stub">
            <div class="total">
                <span>Total</span>
                <output id="total" for="quantity" aria-live="polite">Rp {{ number_format($initialTotal, 0, ',', '.') }}</output>
            </div>
            <button type="submit" class="btn">Simpan perubahan</button>
            <a class="btn btn-quiet" href="{{ route('tickets.index') }}">Batal</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    // Hitung ulang total setiap kategori atau jumlah tiket diganti
    const form    = document.getElementById('ticket-form');
    const totalEl = document.getElementById('total');
    const qty     = document.getElementById('quantity');

    form.addEventListener('change', () => {
        const picked = form.querySelector('input[name="ticket_type"]:checked');
        const price  = picked ? Number(picked.dataset.price) : 0;
        totalEl.textContent = 'Rp ' + (price * Number(qty.value)).toLocaleString('id-ID');
    });
</script>
@endpush
