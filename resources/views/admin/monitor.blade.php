<x-app-layout>
    <x-slot name="header">
        <h2>Monitor lapangan</h2>
    </x-slot>

    <style>
        .mo-sub { margin: 0 0 18px; color: var(--sp-muted); font-size: 15px; }
        .mo-cards { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-bottom: 20px; }
        .mo-card { position: relative; background: var(--sp-surface); border: 1px solid var(--sp-line); border-radius: 18px; padding: 22px; }
        .mo-card.mo-busy { border-color: rgba(16, 185, 129, 0.6); }
        .mo-card.mo-free { border-color: rgba(200, 255, 0, 0.45); }
        .mo-card.mo-clean { border-color: rgba(245, 158, 11, 0.6); }
        .mo-flag { position: absolute; top: 0; right: 18px; padding: 5px 14px; border-radius: 0 0 10px 10px; font-size: 12px; font-weight: 700; }
        .mo-busy .mo-flag { background: var(--sp-ok); color: #052E22; }
        .mo-free .mo-flag { background: var(--sp-neon); color: var(--sp-neon-ink); }
        .mo-clean .mo-flag { background: var(--sp-warn); color: #2A1B00; }
        .mo-card h3 { margin: 6px 0 2px; font-size: 20px; font-weight: 600; color: #fff; }
        .mo-card p { margin: 3px 0; color: var(--sp-muted); font-size: 15px; }
        .mo-time { display: flex; justify-content: space-between; align-items: baseline; margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--sp-line); }
        .mo-time b { font-size: 22px; font-weight: 600; color: var(--sp-neon); font-variant-numeric: tabular-nums; }
        .mo-card form { margin-top: 14px; }

        .mo-matrix { overflow-x: auto; }
        .mo-grid { display: grid; gap: 6px; align-items: center; min-width: 640px; }
        .mo-h { font-size: 12px; color: var(--sp-muted); text-align: center; }
        .mo-name { font-size: 15px; font-weight: 500; color: var(--sp-text); }
        .mo-cell { height: 30px; border-radius: 6px; }
        .mo-cell.used { background: var(--sp-neon); }
        .mo-cell.pending { background: rgba(245, 158, 11, 0.7); }
        .mo-cell.free { border: 1px solid var(--sp-line); background: var(--sp-surface-2); }
        .mo-cell.past { background: rgba(255, 255, 255, 0.04); }
        .mo-cell.none { background: transparent; }
        .mo-legend { display: flex; flex-wrap: wrap; gap: 18px; margin-top: 16px; font-size: 13px; color: var(--sp-muted); }
        .mo-legend i { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
        @media (max-width: 760px) { .mo-cards { grid-template-columns: minmax(0, 1fr); } }
    </style>

    <div class="sp-wrap">
        @if (session('success'))
            <div class="sp-alert ok">{{ session('success') }}</div>
        @endif

        <p class="mo-sub">
            Kondisi pukul {{ now()->format('H.i') }}, {{ now()->locale('id')->translatedFormat('l, j F Y') }}. Halaman ini memuat ulang sendiri setiap 1 menit.
        </p>

        <div class="mo-cards">
            @foreach ($courts as $court)
                @php
                    if ($court->status !== 'aktif') {
                        $state = 'clean';
                        $flag = 'PEMBERSIHAN';
                    } elseif ($court->now_booking) {
                        $state = 'busy';
                        $flag = 'SEDANG DIGUNAKAN';
                    } else {
                        $state = 'free';
                        $flag = 'SIAP / KOSONG';
                    }
                @endphp

                <article class="mo-card mo-{{ $state }}">
                    <span class="mo-flag">{{ $flag }}</span>
                    <h3>{{ $court->name }}, {{ $court->sport_label }}</h3>
                    <p>Lantai {{ $court->surface }}</p>

                    @if ($state === 'busy')
                        <p>Pemesan: {{ $court->now_booking->user->name }}</p>
                        <div class="mo-time" x-data="countdown('{{ now()->setTime($court->now_booking->end_hour, 0)->toIso8601String() }}')">
                            <span class="sp-muted">Sisa waktu</span>
                            <b x-text="label"></b>
                        </div>
                    @elseif ($state === 'free')
                        <p>
                            @if ($court->next_booking)
                                Pesanan berikutnya: {{ sprintf('%02d.00', $court->next_booking->start_hour) }}, {{ $court->next_booking->user->name }}
                            @else
                                Tidak ada pesanan berikutnya hari ini.
                            @endif
                        </p>
                    @else
                        <p>Ditutup untuk pelanggan selama pembersihan atau perawatan.</p>
                    @endif

                    @if ($state !== 'busy')
                        <form method="POST" action="{{ route('admin.monitor.toggle', $court) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="sp-btn sp-btn-ghost sp-btn-sm">
                                {{ $court->status === 'aktif' ? 'Tandai pembersihan' : 'Buka kembali' }}
                            </button>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>

        <section class="sp-card mo-matrix">
            <h3 style="margin: 0 0 14px; font-size: 18px; font-weight: 600; color: #fff;">Matriks jadwal hari ini</h3>

            <div class="mo-grid" style="grid-template-columns: 110px repeat({{ $maxClose - $minOpen }}, minmax(0, 1fr));">
                <span></span>
                @for ($h = $minOpen; $h < $maxClose; $h++)
                    <span class="mo-h">{{ sprintf('%02d', $h) }}</span>
                @endfor

                @foreach ($courts as $court)
                    <span class="mo-name">{{ $court->name }}</span>
                    @for ($h = $minOpen; $h < $maxClose; $h++)
                        <span class="mo-cell {{ $court->cells[$h] ?? 'none' }}"></span>
                    @endfor
                @endforeach
            </div>

            <div class="mo-legend">
                <span><i style="background: var(--sp-neon);"></i>Terkonfirmasi atau selesai</span>
                <span><i style="background: rgba(245, 158, 11, 0.7);"></i>Menunggu bayar atau verifikasi</span>
                <span><i style="border: 1px solid var(--sp-line); background: var(--sp-surface-2);"></i>Kosong</span>
                <span><i style="background: rgba(255, 255, 255, 0.06);"></i>Sudah lewat</span>
            </div>
        </section>
    </div>

    <script>setTimeout(() => location.reload(), 60000);</script>
</x-app-layout>