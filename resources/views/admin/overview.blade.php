@php
    $hour = now()->hour;
    $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $first = explode(' ', trim(auth()->user()->name))[0];
@endphp

<x-app-layout>
    <style>
        .ov-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 20px; }
        .ov-stat { background: var(--sp-surface); border: 1px solid var(--sp-line); border-radius: 18px; padding: 20px 22px; display: flex; gap: 14px; align-items: flex-start; }
        .ov-ico { flex: none; width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; }
        .ov-stat small { color: var(--sp-muted); font-size: 14px; }
        .ov-stat b { display: block; margin: 4px 0 2px; font-size: 26px; font-weight: 600; color: #fff; line-height: 1.1; }
        .ov-stat span { font-size: 13px; color: var(--sp-muted); }
        .ov-stat a { color: var(--sp-neon); font-size: 14px; text-decoration: none; }
        .ov-row { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr); gap: 20px; align-items: start; }
        .ov-row h3 { margin: 0 0 14px; font-size: 18px; font-weight: 600; color: #fff; }
        .ov-chart { position: relative; height: 280px; }
        .ov-item { display: flex; justify-content: space-between; gap: 10px; padding: 11px 0; border-bottom: 1px solid var(--sp-line); font-size: 15px; }
        .ov-item:last-child { border-bottom: 0; }
        .ov-item small { display: block; color: var(--sp-muted); font-size: 13px; }
        @media (max-width: 1100px) { .ov-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 900px) { .ov-row { grid-template-columns: minmax(0, 1fr); } }
        @media (max-width: 520px) { .ov-stats { grid-template-columns: minmax(0, 1fr); } }
    </style>

    <div class="sp-wrap">
        <section class="sp-hero">
            <svg class="sp-hero-lines" viewBox="0 0 300 180" fill="none" stroke="#C8FF00" stroke-opacity="0.16" stroke-width="2" aria-hidden="true">
                <rect x="2" y="2" width="296" height="176" />
                <path d="M150 2v176" />
                <circle cx="150" cy="90" r="34" />
                <rect x="2" y="50" width="44" height="80" />
                <rect x="254" y="50" width="44" height="80" />
            </svg>

            <div class="sp-clock" x-data="{ now: new Date() }" x-init="setInterval(() => now = new Date(), 1000)">
                <b x-text="now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false })"></b>
                <span>{{ now()->locale('id')->translatedFormat('l, j F Y') }}</span>
            </div>

            <h1>Selamat datang di Sewa Lapangan</h1>
            <p>{{ $greet }}, {{ $first }}. Berikut kondisi penyewaan hari ini{{ $stats['pending'] > 0 ? ', dan ada ' . $stats['pending'] . ' pembayaran yang menunggu keputusanmu.' : '. Semua pembayaran sudah diperiksa.' }}</p>

            <div class="sp-hero-actions">
                <a href="{{ route('admin.verifications.index') }}" class="sp-btn">
                    Periksa pembayaran{{ $stats['pending'] > 0 ? ' (' . $stats['pending'] . ')' : '' }}
                </a>
                <a href="{{ route('admin.monitor') }}" class="sp-btn sp-btn-ghost">Monitor lapangan</a>
                <a href="{{ route('admin.pricing') }}" class="sp-btn sp-btn-ghost">Atur harga</a>
                <a href="{{ route('admin.reports') }}" class="sp-btn sp-btn-ghost">Lihat laporan</a>
            </div>
        </section>

        <div class="ov-stats">
            <div class="ov-stat">
                <div class="ov-ico" style="background: rgba(200,255,0,.12); color: #C8FF00;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h18v10H3zM12 9.5a2.5 2.5 0 100 5 2.5 2.5 0 000-5zM6 10v.01M18 14v.01" /></svg>
                </div>
                <div>
                    <small>Pendapatan hari ini</small>
                    <b>Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</b>
                    <span>Dari pesanan terkonfirmasi</span>
                </div>
            </div>

            <div class="ov-stat">
                <div class="ov-ico" style="background: rgba(34,211,238,.12); color: #22D3EE;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a9 9 0 109 9h-9z" /></svg>
                </div>
                <div>
                    <small>Tingkat okupansi slot</small>
                    <b>{{ $stats['occupancy'] }}%</b>
                    <span>Dari seluruh jam lapangan aktif</span>
                </div>
            </div>

            <div class="ov-stat">
                <div class="ov-ico" style="background: rgba(245,158,11,.12); color: #F59E0B;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 2" /></svg>
                </div>
                <div>
                    <small>Total jam tersewa</small>
                    <b>{{ $stats['rented'] }} jam</b>
                    <span>Dari total {{ $stats['available'] }} slot tersedia</span>
                </div>
            </div>

            <div class="ov-stat">
                <div class="ov-ico" style="background: rgba(251,113,133,.12); color: #FB7185;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 3L5 14h6l-1 7 8-11h-6l1-7z" /></svg>
                </div>
                <div>
                    <small>Harga dinamis</small>
                    <b style="color: {{ $surgeOn ? 'var(--sp-bad)' : 'var(--sp-muted)' }};">{{ $surgeOn ? 'Aktif +' . $surgePercent . '%' : 'Mati' }}</b>
                    <a href="{{ route('admin.pricing') }}">Atur harga</a>
                </div>
            </div>
        </div>

        <div class="ov-row">
            <section class="sp-card">
                <h3>Tren pendapatan dan jam tersewa, 7 hari terakhir</h3>
                <div class="ov-chart"><canvas id="weekChart" aria-label="Grafik pendapatan dan jam tersewa tujuh hari terakhir" role="img"></canvas></div>
            </section>

            <section class="sp-card">
                <h3>Pesanan terbaru</h3>

                @forelse ($recent as $booking)
                    <div class="ov-item">
                        <div>
                            {{ $booking->user->name }}
                            <small>{{ $booking->court->name }}, {{ $booking->play_date->format('d M') }}, {{ $booking->time_range }}</small>
                        </div>
                        <span class="st st-{{ $booking->status }}" style="align-self: flex-start;">{{ $booking->status_label }}</span>
                    </div>
                @empty
                    <p class="sp-muted" style="margin: 0;">Belum ada pesanan.</p>
                @endforelse
            </section>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const canvas = document.getElementById('weekChart');

        if (canvas && window.Chart) {
            const grid = '#262E44';
            const tick = '#8E98AF';

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: @json($chartLabels),
                    datasets: [
                        {
                            label: 'Pendapatan (juta Rp)',
                            data: @json($chartRevenue),
                            borderColor: '#C8FF00',
                            backgroundColor: 'rgba(200, 255, 0, 0.12)',
                            fill: true,
                            tension: 0.35,
                            yAxisID: 'y',
                        },
                        {
                            label: 'Jam tersewa',
                            data: @json($chartHours),
                            borderColor: '#22D3EE',
                            borderDash: [6, 6],
                            tension: 0.35,
                            yAxisID: 'y1',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { labels: { color: '#B5BED2' } } },
                    scales: {
                        x: { ticks: { color: tick }, grid: { color: grid } },
                        y: { beginAtZero: true, ticks: { color: tick }, grid: { color: grid } },
                        y1: { beginAtZero: true, position: 'right', ticks: { color: '#22D3EE', precision: 0 }, grid: { drawOnChartArea: false } },
                    },
                },
            });
        }
    </script>
</x-app-layout>