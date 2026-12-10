<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    private function authorizeAccess(Booking $booking): void
    {
        abort_unless(
            $booking->user_id === auth()->id() || auth()->user()->role === 'admin',
            403
        );
    }

    public function index()
    {
        Booking::expireStale();

        $bookings = Booking::with('court')
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        $active = $bookings->whereIn('status', ['menunggu_bayar', 'menunggu_verifikasi', 'terkonfirmasi']);
        $history = $bookings->whereIn('status', ['selesai', 'batal', 'ditolak']);

        return view('bookings.index', compact('active', 'history'));
    }

    public function show(Booking $booking)
    {
        $this->authorizeAccess($booking);

        Booking::expireStale();
        $booking->refresh()->load(['court', 'user']);

        return view('bookings.show', compact('booking'));
    }

    public function store(Request $request)
    {
        Booking::expireStale();

        $data = $request->validate([
            'court_id' => 'required|exists:courts,id',
            'play_date' => 'required|date|after_or_equal:today|before_or_equal:' . today()->addDays(13)->toDateString(),
            'start_hour' => 'required|integer|min:0|max:23',
            'end_hour' => 'required|integer|gt:start_hour|max:24',
        ], [
            'start_hour.required' => 'Pilih jam bermain terlebih dahulu.',
            'end_hour.required' => 'Pilih jam bermain terlebih dahulu.',
            'play_date.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
        ]);

        $booking = DB::transaction(function () use ($data) {
            // Kunci baris lapangan supaya dua pesanan bersamaan tidak bisa lolos bersama-sama.
            $court = Court::whereKey($data['court_id'])->lockForUpdate()->firstOrFail();

            $start = (int) $data['start_hour'];
            $end = (int) $data['end_hour'];
            $date = Carbon::parse($data['play_date'])->startOfDay();

            if ($court->status !== 'aktif') {
                throw ValidationException::withMessages(['court_id' => 'Lapangan ini sedang tidak tersedia.']);
            }

            if ($start < $court->open_hour || $end > $court->close_hour) {
                throw ValidationException::withMessages(['start_hour' => 'Jam yang dipilih di luar jam operasional.']);
            }

            if (($end - $start) > 4) {
                throw ValidationException::withMessages(['end_hour' => 'Maksimal 4 jam untuk satu pemesanan.']);
            }

            if ($date->copy()->setTime($start, 0)->lte(now())) {
                throw ValidationException::withMessages(['start_hour' => 'Jam yang dipilih sudah lewat.']);
            }

            $clash = Booking::where('court_id', $court->id)
                ->whereDate('play_date', $date->toDateString())
                ->blocking()
                ->where('start_hour', '<', $end)
                ->where('end_hour', '>', $start)
                ->exists();

            if ($clash) {
                throw ValidationException::withMessages([
                    'start_hour' => 'Maaf, jam itu baru saja dipesan orang lain. Pilih jam lain.',
                ]);
            }

            do {
                $code = 'BK-' . now()->format('md') . '-' . strtoupper(Str::random(4));
            } while (Booking::where('code', $code)->exists());

            return Booking::create([
                'code' => $code,
                'user_id' => auth()->id(),
                'court_id' => $court->id,
                'play_date' => $date->toDateString(),
                'start_hour' => $start,
                'end_hour' => $end,
                'total_price' => $court->priceForRange($start, $end),
                'status' => 'menunggu_bayar',
                'expires_at' => now()->addHour(),
            ]);
        });

        if (Route::has('bookings.show')) {
            return redirect()->route('bookings.show', $booking)
                ->with('success', 'Pesanan dibuat. Selesaikan pembayaran dalam 1 jam.');
        }

        return redirect()
            ->route('courts.show', [$booking->court_id, 'date' => $booking->play_date->toDateString()])
            ->with('success', 'Pesanan ' . $booking->code . ' dibuat, total Rp ' . number_format($booking->total_price, 0, ',', '.') . '.');
    }

    public function uploadProof(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === auth()->id(), 403);

        Booking::expireStale();
        $booking->refresh();

        if ($booking->status !== 'menunggu_bayar') {
            return back()->withErrors(['payment_proof' => 'Pesanan ini sudah tidak menunggu pembayaran.']);
        }

        $request->validate([
            'payment_proof' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'payment_proof.required' => 'Pilih foto bukti transfer terlebih dahulu.',
            'payment_proof.image' => 'File harus berupa gambar.',
            'payment_proof.mimes' => 'Format yang diterima hanya jpg atau png.',
            'payment_proof.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        if ($booking->payment_proof) {
            Storage::disk('local')->delete($booking->payment_proof);
        }

        // Disimpan di folder privat, hanya bisa dibuka lewat halaman yang dicek hak aksesnya.
        $path = $request->file('payment_proof')->store('payment-proofs', 'local');

        $booking->update([
            'payment_proof' => $path,
            'status' => 'menunggu_verifikasi',
            'admin_note' => null,
        ]);

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Bukti pembayaran terkirim. Admin akan memeriksanya.');
    }

    public function proof(Booking $booking)
    {
        $this->authorizeAccess($booking);

        abort_unless(
            $booking->payment_proof && Storage::disk('local')->exists($booking->payment_proof),
            404
        );

        return Storage::disk('local')->response($booking->payment_proof);
    }

    public function cancel(Booking $booking)
    {
        abort_unless($booking->user_id === auth()->id(), 403);

        Booking::expireStale();
        $booking->refresh();

        if (! $booking->can_cancel) {
            return back()->withErrors(['cancel' => 'Pesanan ini tidak bisa dibatalkan lagi.']);
        }

        $booking->update([
            'status' => 'batal',
            'admin_note' => 'Dibatalkan oleh pelanggan.',
        ]);

        return redirect()->route('bookings.index')
            ->with('success', 'Pesanan ' . $booking->code . ' dibatalkan.');
    }
}