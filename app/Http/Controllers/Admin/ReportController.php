<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function data(Request $request): array
    {
        Booking::expireStale();

        try {
            $month = $request->filled('bulan')
                ? Carbon::createFromFormat('!Y-m', $request->bulan)->startOfMonth()
                : today()->startOfMonth();
        } catch (\Throwable $e) {
            $month = today()->startOfMonth();
        }

        $bookings = Booking::with(['user', 'court'])
            ->whereIn('status', ['terkonfirmasi', 'selesai'])
            ->whereBetween('play_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderBy('play_date')
            ->orderBy('start_hour')
            ->get();

        $perCourt = $bookings->groupBy('court_id')->map(fn ($rows) => [
            'name' => $rows->first()->court->name,
            'sport' => $rows->first()->court->sport_label,
            'count' => $rows->count(),
            'hours' => $rows->sum(fn ($b) => $b->hours),
            'revenue' => $rows->sum('total_price'),
        ])->sortByDesc('revenue')->values();

        $summary = [
            'count' => $bookings->count(),
            'hours' => $bookings->sum(fn ($b) => $b->hours),
            'revenue' => $bookings->sum('total_price'),
            'top' => $perCourt->first()['name'] ?? '-',
        ];

        $months = collect(range(0, 11))
            ->map(fn ($i) => today()->startOfMonth()->subMonths($i))
            ->map(fn ($m) => [
                'value' => $m->format('Y-m'),
                'label' => $m->locale('id')->translatedFormat('F Y'),
            ]);

        return compact('month', 'bookings', 'perCourt', 'summary', 'months');
    }

    public function index(Request $request)
    {
        return view('admin.reports', $this->data($request));
    }

    public function pdf(Request $request)
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return back()->withErrors(['pdf' => 'Paket PDF belum terpasang. Gunakan tombol Cetak.']);
        }

        $data = $this->data($request);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.report-pdf', $data)
            ->setPaper('a4', 'portrait')
            ->download('laporan-sewa-lapangan-' . $data['month']->format('Y-m') . '.pdf');
    }
}