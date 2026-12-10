@php
    $money = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan penyewaan</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        h2 { font-size: 13px; margin: 22px 0 6px; }
        .sub { color: #555; margin: 0 0 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 5px 6px; text-align: left; }
        th { background: #e9e9e9; }
        .r { text-align: right; }
        .sum td { border: 0; padding: 2px 0; }
        .foot { margin-top: 20px; color: #666; font-size: 10px; }
    </style>
</head>
<body>
    <h1>Laporan Penyewaan Lapangan</h1>
    <p class="sub">Periode {{ $month->locale('id')->translatedFormat('F Y') }}. Hanya pesanan terkonfirmasi dan selesai.</p>

    <table class="sum" style="width: 60%;">
        <tr><td>Jumlah pesanan</td><td>: {{ $summary['count'] }}</td></tr>
        <tr><td>Total jam tersewa</td><td>: {{ $summary['hours'] }} jam</td></tr>
        <tr><td>Total pendapatan</td><td>: {{ $money($summary['revenue']) }}</td></tr>
        <tr><td>Lapangan terlaris</td><td>: {{ $summary['top'] }}</td></tr>
    </table>

    <h2>Rekap per lapangan</h2>
    <table>
        <thead>
            <tr><th>Lapangan</th><th>Olahraga</th><th class="r">Pesanan</th><th class="r">Jam</th><th class="r">Pendapatan</th></tr>
        </thead>
        <tbody>
            @forelse ($perCourt as $row)
                <tr>
                    <td>{{ $row['name'] }}</td>
                    <td>{{ $row['sport'] }}</td>
                    <td class="r">{{ $row['count'] }}</td>
                    <td class="r">{{ $row['hours'] }}</td>
                    <td class="r">{{ $money($row['revenue']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Rincian pesanan</h2>
    <table>
        <thead>
            <tr><th>Tanggal</th><th>Kode</th><th>Pemesan</th><th>Lapangan</th><th>Jam</th><th>Status</th><th class="r">Total</th></tr>
        </thead>
        <tbody>
            @forelse ($bookings as $booking)
                <tr>
                    <td>{{ $booking->play_date->format('d/m/Y') }}</td>
                    <td>{{ $booking->code }}</td>
                    <td>{{ $booking->user->name }}</td>
                    <td>{{ $booking->court->name }}</td>
                    <td>{{ $booking->time_range }}</td>
                    <td>{{ $booking->status_label }}</td>
                    <td class="r">{{ $money($booking->total_price) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="foot">Dicetak {{ now()->locale('id')->translatedFormat('l, j F Y H.i') }} WIB.</p>
</body>
</html>