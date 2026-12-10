<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->role === 'admin' && Route::has('admin.dashboard')) {
            return redirect()->route('admin.dashboard');
        }

        Booking::expireStale();

        $activeStatuses = ['menunggu_bayar', 'menunggu_verifikasi', 'terkonfirmasi'];

        $upcoming = Booking::with('court')
            ->where('user_id', $user->id)
            ->whereIn('status', $activeStatuses)
            ->orderBy('play_date')
            ->orderBy('start_hour')
            ->first();

        $paid = Booking::where('user_id', $user->id)
            ->whereIn('status', ['terkonfirmasi', 'selesai'])
            ->get();

        $stats = [
            'active' => Booking::where('user_id', $user->id)->whereIn('status', $activeStatuses)->count(),
            'hours' => $paid->sum(fn ($b) => $b->hours),
            'spent' => $paid->sum('total_price'),
        ];

        return view('dashboard', compact('upcoming', 'stats'));
    }
}