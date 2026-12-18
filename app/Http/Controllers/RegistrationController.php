<?php

namespace App\Http\Controllers;

use App\Mail\TicketConfirmation;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

// Semua halaman di controller ini hanya bisa dibuka setelah login
// (diatur lewat middleware 'auth' di routes/web.php).
class RegistrationController extends Controller
{
    // GET /  -> tampilkan halaman form pesan tiket
    public function create(Request $request)
    {
        return view('register', [
            'tickets' => config('konser.tickets'),
            'maxPerOrder' => config('konser.max_per_order'),
            'instructors' => config('konser.instructors'),
            'user' => $request->user(),
        ]);
    }

    // POST /daftar  -> simpan pesanan tiket baru
    public function store(Request $request)
    {
        // 1. Cek isian form. Kalau ada yang salah, Laravel otomatis
        //    kembali ke form dan menampilkan pesan error di bawah kolomnya.
        $data = $this->validateTicket($request);

        // 2. Hitung total harga, buat kode tiket, dan tandai pemiliknya
        $data['total_price'] = $this->totalPrice($data);
        $data['ticket_code'] = $this->generateTicketCode();
        $data['user_id'] = $request->user()->id;

        // 3. Simpan ke database
        $registration = Registration::create($data);

        // 4. Kirim email konfirmasi ke alamat yang diisi di form
        try {
            Mail::to($registration->email)->send(new TicketConfirmation($registration));
            $registration->update(['email_sent_at' => now()]);
        } catch (\Throwable $e) {
            report($e); // detail error dicatat di storage/logs/laravel.log

            return redirect()
                ->route('register.success', $registration)
                ->with('mail_error', $e->getMessage());
        }

        // 5. Pindah ke halaman bukti registrasi
        return redirect()->route('register.success', $registration);
    }

    // GET /tiket/{kode}  -> halaman bukti registrasi
    public function success(Request $request, Registration $registration)
    {
        $this->ensureOwner($request, $registration);

        return view('success', ['registration' => $registration]);
    }

    // GET /tiket-saya  -> daftar semua tiket milik akun yang login
    public function index(Request $request)
    {
        return view('tickets.index', [
            'registrations' => $request->user()->registrations()->latest()->get(),
        ]);
    }

    // GET /tiket/{kode}/edit  -> form ubah tiket
    public function edit(Request $request, Registration $registration)
    {
        $this->ensureOwner($request, $registration);

        return view('tickets.edit', [
            'registration' => $registration,
            'tickets' => config('konser.tickets'),
            'maxPerOrder' => config('konser.max_per_order'),
        ]);
    }

    // PUT /tiket/{kode}  -> simpan perubahan tiket
    public function update(Request $request, Registration $registration)
    {
        $this->ensureOwner($request, $registration);

        $data = $this->validateTicket($request);
        $data['total_price'] = $this->totalPrice($data);

        // Kode tiket tidak berubah, jadi e-tiket yang sudah dikirim tetap berlaku.
        $registration->update($data);

        return redirect()->route('tickets.index')
            ->with('status', 'Tiket '.$registration->ticket_code.' berhasil diubah.');
    }

    // DELETE /tiket/{kode}  -> batalkan (hapus) tiket
    public function destroy(Request $request, Registration $registration)
    {
        $this->ensureOwner($request, $registration);

        $code = $registration->ticket_code;
        $registration->delete();

        return redirect()->route('tickets.index')
            ->with('status', 'Tiket '.$code.' sudah dibatalkan.');
    }

    // Hanya pemilik tiket yang boleh melihat, mengubah, atau menghapusnya.
    // Kalau bukan miliknya, tampilkan error 403 (Forbidden).
    private function ensureOwner(Request $request, Registration $registration): void
    {
        abort_unless((int) $registration->user_id === (int) $request->user()->id, 403);
    }

    // Aturan isian form tiket, dipakai saat pesan baru dan saat edit
    private function validateTicket(Request $request): array
    {
        $tickets = config('konser.tickets');
        $max = config('konser.max_per_order');

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'ticket_type' => ['required', Rule::in(array_keys($tickets))],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.$max],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar, contoh: nama@gmail.com',
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.regex' => 'Nomor HP hanya boleh angka, spasi, + atau -, minimal 8 digit.',
            'ticket_type.required' => 'Pilih salah satu kategori tiket.',
            'ticket_type.in' => 'Kategori tiket tidak dikenal.',
            'quantity.required' => 'Pilih jumlah tiket.',
            'quantity.integer' => 'Jumlah tiket harus angka.',
            'quantity.min' => 'Minimal 1 tiket.',
            'quantity.max' => 'Maksimal '.$max.' tiket per pendaftaran.',
        ]);
    }

    private function totalPrice(array $data): int
    {
        return config("konser.tickets.{$data['ticket_type']}.price") * $data['quantity'];
    }

    // Membuat kode unik seperti GSF-7KQ2XM.
    // Huruf/angka yang mirip (O dan 0, I dan 1) sengaja tidak dipakai
    // supaya kode gampang dibaca petugas di pintu masuk.
    private function generateTicketCode(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $random = '';
            for ($i = 0; $i < 6; $i++) {
                $random .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $code = config('konser.code_prefix').'-'.$random;
        } while (Registration::where('ticket_code', $code)->exists());

        return $code;
    }
}
