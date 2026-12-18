<?php

namespace App\Http\Controllers;

use App\Models\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Data "realtime" untuk halaman yang sedang dibuka.
// Browser memanggil endpoint ini tiap beberapa detik (polling).
// Kalau datanya tidak berubah, server cukup membalas 304 (Not Modified) tanpa isi.
// Semua endpoint di sini hanya MEMBACA data, tidak mengubah apa pun.
class LiveController extends Controller
{
    // GET /live/stats  -> jumlah tiket terpesan per zona + jumlah tiket milik akun ini
    public function stats(Request $request): JsonResponse
    {
        $zones = array_fill_keys(array_keys(config('konser.tickets')), 0);

        $sums = Registration::query()
            ->selectRaw('ticket_type, SUM(quantity) as total')
            ->groupBy('ticket_type')
            ->pluck('total', 'ticket_type');

        foreach ($sums as $type => $total) {
            if (array_key_exists($type, $zones)) {
                $zones[$type] = (int) $total;
            }
        }

        return $this->respond($request, [
            'zones' => $zones,
            'total' => array_sum($zones),
            'mine' => $request->user()->registrations()->count(),
        ]);
    }

    // GET /live/tiket-saya  -> isi daftar "Tiket saya" (HTML yang sama dengan halamannya)
    public function tickets(Request $request): JsonResponse
    {
        $registrations = $request->user()->registrations()->latest()->get();

        return $this->respond($request, [
            'count' => $registrations->count(),
            'codes' => $registrations->pluck('ticket_code'),
            'html' => view('tickets.partials.list', ['registrations' => $registrations])->render(),
        ]);
    }

    // GET /live/tiket/{kode}  -> detail satu tiket (untuk halaman e-tiket dan edit)
    // Tiket yang sudah dihapus otomatis membalas 404.
    public function ticket(Request $request, Registration $registration): JsonResponse
    {
        abort_unless((int) $registration->user_id === (int) $request->user()->id, 403);

        return $this->respond($request, [
            'code' => $registration->ticket_code,
            'name' => $registration->name,
            'email' => $registration->email,
            'label' => $registration->ticketLabel(),
            'quantity' => $registration->quantity,
            'total' => $registration->totalRupiah(),
            'email_sent' => $registration->email_sent_at !== null,
            'updated_at' => $registration->updated_at?->toIso8601String(),
        ]);
    }

    // Balas JSON + ETag. Kalau browser sudah punya versi yang sama, balas 304 saja (hemat).
    private function respond(Request $request, array $data): JsonResponse
    {
        $response = response()->json($data);
        $response->setEtag(md5($response->getContent()));
        $response->headers->set('Cache-Control', 'private, no-cache');
        $response->isNotModified($request);

        return $response;
    }
}
