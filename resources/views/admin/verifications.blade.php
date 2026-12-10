<x-app-layout>
    <x-slot name="header">
        <h2>Verifikasi pembayaran</h2>
    </x-slot>

    <style>
        .vf-card { background: var(--sp-surface); border: 1px solid var(--sp-line); border-radius: 18px; padding: 20px 22px; margin-bottom: 14px; display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr); gap: 18px; }
        .vf-card h4 { margin: 0 0 4px; font-size: 20px; font-weight: 600; color: #fff; }
        .vf-card p { margin: 2px 0; color: var(--sp-muted); font-size: 15px; }
        .vf-price { font-size: 22px; font-weight: 600; color: var(--sp-neon); margin-top: 8px; }
        .vf-act { display: flex; flex-direction: column; gap: 10px; }
        .vf-act form { display: flex; gap: 8px; flex-wrap: wrap; }
        .vf-act .sp-input { flex: 1; min-width: 160px; }
        .vf-title { margin: 28px 0 12px; font-size: 20px; font-weight: 600; color: #fff; }
        .vf-empty { text-align: center; padding: 36px 20px; color: var(--sp-muted); }
        @media (max-width: 760px) { .vf-card { grid-template-columns: minmax(0, 1fr); } }
    </style>

    <div class="sp-wrap">
        @if (session('success'))
            <div class="sp-alert ok">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="sp-alert bad">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <p class="sp-muted" style="margin: 0 0 16px;">{{ $pending->count() }} pesanan menunggu keputusanmu, urut dari yang paling lama.</p>

        @forelse ($pending as $booking)
            <article class="vf-card">
                <div>
                    <h4>{{ $booking->user->name }}</h4>
                    <p>{{ $booking->court->name }}, {{ $booking->court->sport_label }}</p>
                    <p>{{ $booking->play_date->locale('id')->translatedFormat('l, j F Y') }}, {{ $booking->time_range }}</p>
                    <p>Kode {{ $booking->code }}, dikirim {{ $booking->updated_at->locale('id')->translatedFormat('j M, H.i') }}</p>
                    <div class="vf-price">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</div>
                </div>

                <div class="vf-act">
                    <a href="{{ route('bookings.proof.show', $booking) }}" target="_blank" class="sp-btn sp-btn-ghost sp-btn-sm">Lihat bukti transfer</a>

                    <form method="POST" action="{{ route('admin.verifications.approve', $booking) }}">
                        @csrf
                        <button type="submit" class="sp-btn sp-btn-sm">Setujui pembayaran</button>
                    </form>

                    <form method="POST" action="{{ route('admin.verifications.reject', $booking) }}">
                        @csrf
                        <input type="text" name="admin_note" class="sp-input" placeholder="Alasan penolakan" required maxlength="200">
                        <button type="submit" class="sp-btn sp-btn-danger sp-btn-sm">Tolak</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="sp-card vf-empty">Tidak ada pembayaran yang menunggu. Semua sudah diperiksa.</div>
        @endforelse

        @if ($decided->isNotEmpty())
            <h3 class="vf-title">Keputusan terakhir</h3>

            <div class="sp-card" style="padding: 8px 12px; overflow-x: auto;">
                <table class="sp-table">
                    <thead>
                        <tr><th>Pemesan</th><th>Lapangan</th><th>Jadwal</th><th>Status</th><th>Catatan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($decided as $booking)
                            <tr>
                                <td>{{ $booking->user->name }}</td>
                                <td>{{ $booking->court->name }}</td>
                                <td>{{ $booking->play_date->format('d M') }}, {{ $booking->time_range }}</td>
                                <td><span class="st st-{{ $booking->status }}">{{ $booking->status_label }}</span></td>
                                <td class="sp-muted">{{ $booking->admin_note ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-app-layout>