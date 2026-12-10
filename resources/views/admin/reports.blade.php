@php
    $money = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $monthLabel = $month->locale('id')->translatedFormat('F Y');
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2>Laporan penyewaan, {{ $monthLabel }}</h2>
    </x-slot>

    <style>
        .rp-filter { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; margin-bottom: 18px; }
        .rp-filter select { max-width: 240px; }
        .rp-actions { display: flex; gap: 10px; }
        .rp-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 20px; }
        .rp-stat { background: var(--sp-surface); border: 1px solid var(--sp-line); border-radius: 18px; padding: 18px 22px; }
        .rp-stat small { color: var(--sp-muted); font-size: 14px; }
        .rp-stat b { display: block; margin-top: 4px; font-size: 26px; font-weight: 600; color: #fff; line-height: 1.15; }
        .rp-title { margin: 24px 0 12px; font-size: 18px; font-weight: 600; color: #fff; }
        .rp-wrap { overflow-x: auto; padding: 8px 12px; }
        .rp-right { text-align: right; }
        @media (max-width: 860px) { .rp-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

        @media print {
            :root { --sp-bg: #fff; --sp-surface: #fff; --sp-surface-2: #fff; --sp-line: #bbb; --sp-text: #000; --sp-muted: #444; --sp-neon: #000; }
            .sp-top, .sp-tabs, .no-print { display: none !important; }
            body.sp-body { background: #fff !important; color: #000 !important; }
            .sp-head h2, .rp-title, .rp-stat b { color: #000 !important; }
            .st { background: none !important; color: #000 !important; padding: 0 !important; }
        }
    </style>

    <div class="sp-wrap">
        @if ($errors->any())
            <div class="sp-alert bad no-print">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="GET" action="{{ route('admin.reports') }}" class="rp-filter no-print">
            <select name="bulan" class="sp-input" onchange="this.form.submit()" aria-label="Pilih bulan">
                @foreach ($months as $option)
                    <option value="{{ $option['value'] }}" @selected($option['value'] === $month->format('Y-m'))>{{ $option['label'] }}</option>
                @endforeach
            </select>

            <div class="rp-actions">
                @if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class))
                    <a href="{{ route('admin.reports.pdf', ['bulan' => $month->format('Y-m')]) }}" class="sp-btn">Unduh PDF</a>
                @endif
                <button type="button" class="sp-btn sp-btn-ghost" onclick="window.print()">Cetak</button>
            </div>
        </form>

        <div class="rp-stats">
            <div class="rp-stat"><small>Jumlah pesanan</small><b>{{ $summary['count'] }}</b></div>
            <div class="rp-stat"><small>Total jam tersewa</small><b>{{ $summary['hours'] }} jam</b></div>
            <div class="rp-stat"><small>Total pendapatan</small><b>{{ $money($summary['revenue']) }}</b></div>
            <div class="rp-stat"><small>Lapangan terlaris</small><b>{{ $summary['top'] }}</b></div>
        </div>

        <h3 class="rp-title">Rekap per lapangan</h3>
        <div class="sp-card rp-wrap">
            <table class="sp-table">
                <thead>
                    <tr><th>Lapangan</th><th>Olahraga</th><th class="rp-right">Pesanan</th><th class="rp-right">Jam</th><th class="rp-right">Pendapatan</th></tr>
                </thead>
                <tbody>
                    @forelse ($perCourt as $row)
                        <tr>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['sport'] }}</td>
                            <td class="rp-right">{{ $row['count'] }}</td>
                            <td class="rp-right">{{ $row['hours'] }}</td>
                            <td class="rp-right">{{ $money($row['revenue']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="sp-muted" style="text-align:center; padding: 24px;">Belum ada pesanan terkonfirmasi di bulan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h3 class="rp-title">Rincian pesanan</h3>
        <div class="sp-card rp-wrap">
            <table class="sp-table">
                <thead>
                    <tr><th>Tanggal</th><th>Kode</th><th>Pemesan</th><th>Lapangan</th><th>Jam</th><th>Status</th><th class="rp-right">Total</th></tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td>{{ $booking->play_date->format('d/m/Y') }}</td>
                            <td>{{ $booking->code }}</td>
                            <td>{{ $booking->user->name }}</td>
                            <td>{{ $booking->court->name }}</td>
                            <td>{{ $booking->time_range }}</td>
                            <td><span class="st st-{{ $booking->status }}">{{ $booking->status_label }}</span></td>
                            <td class="rp-right">{{ $money($booking->total_price) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="sp-muted" style="text-align:center; padding: 24px;">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>