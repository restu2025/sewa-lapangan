<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Court;

class MonitorController extends Controller
{
    public function index()
    {
        Booking::expireStale();

        $hour = now()->hour;
        $courts = Court::orderBy('name')->get();

        $rows = Booking::with('user')
            ->whereDate('play_date', today()->toDateString())
            ->blocking()
            ->get()
            ->groupBy('court_id');

        foreach ($courts as $court) {
            $mine = $rows->get($court->id, collect());

            $court->now_booking = $mine->first(
                fn ($b) => $b->status === 'terkonfirmasi' && $b->start_hour <= $hour && $hour < $b->end_hour
            );

            $court->next_booking = $mine
                ->filter(fn ($b) => $b->start_hour > $hour)
                ->sortBy('start_hour')
                ->first();

            $cells = [];

            for ($h = $court->open_hour; $h < $court->close_hour; $h++) {
                $b = $mine->first(fn ($x) => $x->start_hour <= $h && $h < $x->end_hour);

                $cells[$h] = $b
                    ? (in_array($b->status, ['terkonfirmasi', 'selesai']) ? 'used' : 'pending')
                    : ($h < $hour ? 'past' : 'free');
            }

            $court->cells = $cells;
        }

        return view('admin.monitor', [
            'courts' => $courts,
            'minOpen' => $courts->min('open_hour') ?? 8,
            'maxClose' => $courts->max('close_hour') ?? 23,
        ]);
    }

    public function toggle(Court $court)
    {
        $court->update(['status' => $court->status === 'aktif' ? 'perawatan' : 'aktif']);

        return back()->with('success', $court->status === 'aktif'
            ? $court->name . ' dibuka kembali untuk pelanggan.'
            : $court->name . ' ditandai pembersihan dan disembunyikan dari pelanggan.');
    }
}