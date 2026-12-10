<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;

class OverviewController extends Controller
{
    public function index()
    {
        Booking::expireStale();

        $today = today();
        $courts = Court::where('status', 'aktif')->get();
        $availableHours = $courts->sum(fn ($c) => $c->close_hour - $c->open_hour);

        $todayRows = Booking::whereDate('play_date', $today->toDateString())
            ->whereIn('status', ['terkonfirmasi', 'selesai'])
            ->get();

        $rentedHours = $todayRows->sum(fn ($b) => $b->hours);

        $stats = [
            'revenue' => $todayRows->sum('total_price'),
            'rented' => $rentedHours,
            'available' => $availableHours,
            'occupancy' => $availableHours > 0 ? round($rentedHours / $availableHours * 100, 1) : 0,
            'pending' => Booking::where('status', 'menunggu_verifikasi')->count(),
        ];

        // Grafik 7 hari terakhir
        $days = collect(range(6, 0))->map(fn ($i) => today()->subDays($i));

        $weekRows = Booking::whereBetween('play_date', [$days->first()->toDateString(), $today->toDateString()])
            ->whereIn('status', ['terkonfirmasi', 'selesai'])
            ->get()
            ->groupBy(fn ($b) => $b->play_date->toDateString());

        $chartLabels = $days->map(fn ($d) => $d->locale('id')->translatedFormat('D'))->values();
        $chartRevenue = $days->map(fn ($d) => round($weekRows->get($d->toDateString(), collect())->sum('total_price') / 1000000, 2))->values();
        $chartHours = $days->map(fn ($d) => $weekRows->get($d->toDateString(), collect())->sum(fn ($b) => $b->hours))->values();

        $recent = Booking::with(['user', 'court'])->latest()->take(6)->get();

        return view('admin.overview', [
            'stats' => $stats,
            'chartLabels' => $chartLabels,
            'chartRevenue' => $chartRevenue,
            'chartHours' => $chartHours,
            'recent' => $recent,
            'surgeOn' => Court::surgeEnabled(),
            'surgePercent' => Court::surgePercent(),
        ]);
    }
}