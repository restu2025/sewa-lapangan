<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CourtController extends Controller
{
    private function resolveDate(Request $request): Carbon
    {
        try {
            $date = $request->filled('date')
                ? Carbon::parse($request->date)->startOfDay()
                : today();
        } catch (\Throwable $e) {
            $date = today();
        }

        if ($date->lt(today())) {
            $date = today();
        }

        if ($date->gt(today()->addDays(13))) {
            $date = today()->addDays(13);
        }

        return $date;
    }

    private function dateOptions()
    {
        return collect(range(0, 13))->map(function ($i) {
            $day = today()->addDays($i);

            return [
                'value' => $day->toDateString(),
                'label' => $day->locale('id')->translatedFormat('l, j M'),
            ];
        });
    }

    public function index(Request $request)
    {
        Booking::expireStale();

        $sports = Court::SPORTS;
        $sport = array_key_exists((string) $request->sport, $sports) ? $request->sport : null;
        $search = trim((string) $request->q);
        $date = $this->resolveDate($request);

        $courts = Court::where('status', 'aktif')
            ->when($sport, fn ($query) => $query->where('sport', $sport))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")
                      ->orWhere('surface', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        $booked = Booking::whereDate('play_date', $date->toDateString())
            ->whereIn('court_id', $courts->pluck('id'))
            ->blocking()
            ->get()
            ->groupBy('court_id')
            ->map(fn ($rows) => $rows->sum(fn ($b) => $b->end_hour - $b->start_hour));

        foreach ($courts as $court) {
            $total = $court->close_hour - $court->open_hour;
            $court->free_hours = max(0, $total - $booked->get($court->id, 0));
        }

        $dateOptions = $this->dateOptions();

        return view('courts.index', compact('courts', 'sports', 'sport', 'search', 'date', 'dateOptions'));
    }

    public function show(Request $request, Court $court)
    {
        abort_if($court->status !== 'aktif', 404);

        Booking::expireStale();

        $date = $this->resolveDate($request);

        $takenHours = Booking::where('court_id', $court->id)
            ->whereDate('play_date', $date->toDateString())
            ->blocking()
            ->get()
            ->flatMap(fn ($b) => range($b->start_hour, $b->end_hour - 1))
            ->unique()
            ->values();

        $slots = collect(range($court->open_hour, $court->close_hour - 1))->map(function ($hour) use ($date, $takenHours) {
            $startsAt = $date->copy()->setTime($hour, 0);

            if ($takenHours->contains($hour)) {
                $state = 'taken';
            } elseif ($startsAt->lte(now())) {
                $state = 'past';
            } else {
                $state = 'free';
            }

            return ['hour' => $hour, 'state' => $state];
        });

        $prices = $court->hourPrices();
        $surgeOn = Court::surgeEnabled();
        $surgePercent = Court::surgePercent();
        $dateOptions = $this->dateOptions();

        return view('courts.show', compact('court', 'date', 'slots', 'dateOptions', 'prices', 'surgeOn', 'surgePercent'));
    }
}