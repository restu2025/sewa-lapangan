<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function index()
    {
        Booking::expireStale();

        $pending = Booking::with(['user', 'court'])
            ->where('status', 'menunggu_verifikasi')
            ->oldest('updated_at')
            ->get();

        $decided = Booking::with(['user', 'court'])
            ->whereIn('status', ['terkonfirmasi', 'ditolak'])
            ->latest('updated_at')
            ->take(8)
            ->get();

        return view('admin.verifications', compact('pending', 'decided'));
    }

    public function approve(Booking $booking)
    {
        if ($booking->status !== 'menunggu_verifikasi') {
            return back()->withErrors(['status' => 'Pesanan ini sudah tidak menunggu verifikasi.']);
        }

        $booking->update(['status' => 'terkonfirmasi', 'admin_note' => null]);

        return back()->with('success', 'Pesanan ' . $booking->code . ' dikonfirmasi.');
    }

    public function reject(Request $request, Booking $booking)
    {
        if ($booking->status !== 'menunggu_verifikasi') {
            return back()->withErrors(['status' => 'Pesanan ini sudah tidak menunggu verifikasi.']);
        }

        $data = $request->validate([
            'admin_note' => 'required|string|min:3|max:200',
        ], [
            'admin_note.required' => 'Tulis alasan penolakan terlebih dahulu.',
            'admin_note.min' => 'Alasan penolakan terlalu singkat.',
        ]);

        $booking->update(['status' => 'ditolak', 'admin_note' => $data['admin_note']]);

        return back()->with('success', 'Pesanan ' . $booking->code . ' ditolak, jamnya dilepas.');
    }
}