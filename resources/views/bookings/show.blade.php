@php
    $stage = [
        'menunggu_bayar' => 1,
        'menunggu_verifikasi' => 2,
        'terkonfirmasi' => 3,
        'selesai' => 4,
    ][$booking->status] ?? null;

    $steps = ['Dipesan', 'Dibayar', 'Diverifikasi', 'Selesai'];
    $isOwner = $booking->user_id === auth()->id();
    $money = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2>Tiket {{ $booking->code }}</h2>
    </x-slot>

    <style>
        .ts-back { display: inline-block; margin: 0 0 14px; color: var(--sp-muted); text-decoration: none; font-size: 15px; }
        .ts-back:hover { color: var(--sp-neon); }
        .ts-layout { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: 20px; align-items: start; }

        .ts-steps { list-style: none; margin: 0 0 22px; padding: 0; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .ts-steps li { position: relative; text-align: center; color: var(--sp-muted); font-size: 14px; }
        .ts-steps li + li::before { content: ''; position: absolute; top: 15px; left: -50%; width: 100%; height: 2px; background: var(--sp-line); }
        .ts-steps li.done::before, .ts-steps li.now::before { background: var(--sp-neon); }
        .ts-dot { position: relative; z-index: 1; width: 32px; height: 32px; margin: 0 auto 8px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: var(--sp-surface-2); border: 1px solid var(--sp-line); font-weight: 600; }
        .ts-steps li.done .ts-dot { background: var(--sp-neon); border-color: var(--sp-neon); color: var(--sp-neon-ink); }
        .ts-steps li.now .ts-dot { border-color: var(--sp-neon); color: var(--sp-neon); }
        .ts-steps li.done, .ts-steps li.now { color: var(--sp-text); }

        .ts-panel h3 { margin: 0 0 6px; font-size: 20px; font-weight: 600; color: #fff; }
        .ts-panel p { margin: 0 0 12px; color: #B5BED2; }
        .ts-cd { font-size: 18px; color: #FBBF24; }
        .ts-pay { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 14px 0 18px; }
        .ts-pay > div { background: var(--sp-surface-2); border: 1px solid var(--sp-line); border-radius: 14px; padding: 14px 16px; }
        .ts-pay small { display: block; color: var(--sp-muted); font-size: 13px; }
        .ts-pay b { display: block; font-size: 20px; color: #fff; font-weight: 600; margin: 2px 0; }
        .ts-pay b.neon { color: var(--sp-neon); }
        .ts-pay span { font-size: 14px; color: var(--sp-muted); }
        .ts-label { display: block; margin-bottom: 8px; font-size: 14px; color: var(--sp-muted); }
        .ts-file { display: block; width: 100%; margin-bottom: 14px; padding: 12px; background: var(--sp-surface-2); border: 1px dashed var(--sp-muted); border-radius: 12px; color: var(--sp-text); font: 400 14px 'Outfit', sans-serif; }
        .ts-code { display: inline-block; margin: 6px 0 12px; padding: 12px 22px; border: 1px dashed var(--sp-neon); border-radius: 14px; font-size: 30px; font-weight: 600; letter-spacing: 2px; color: var(--sp-neon); }
        .ts-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; }

        .ts-row { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--sp-line); font-size: 15px; }
        .ts-row span:first-child { color: var(--sp-muted); }
        .ts-row:last-child { border-bottom: 0; }

        @media (max-width: 860px) {
            .ts-layout { grid-template-columns: minmax(0, 1fr); }
            .ts-pay { grid-template-columns: minmax(0, 1fr); }
        }
    </style>

    <div class="sp-wrap">
        <a href="{{ route('bookings.index') }}" class="ts-back">Kembali ke tiket dan riwayat</a>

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

        <div class="ts-layout">
            <section class="sp-card ts-panel">
                @if ($stage)
                    <ol class="ts-steps" aria-label="Tahapan pesanan">
                        @foreach ($steps as $i => $label)
                            <li class="{{ $i < $stage ? 'done' : ($i === $stage ? 'now' : '') }}">
                                <span class="ts-dot">@if ($i < $stage)&#10003;@else{{ $i + 1 }}@endif</span>
                                <span>{{ $label }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif

                @if ($booking->status === 'menunggu_bayar')
                    <h3>Selesaikan pembayaran</h3>
                    <p>Transfer sesuai jumlah di bawah, lalu unggah bukti transfernya. Kalau waktunya habis, pesanan batal otomatis dan jamnya kembali kosong.</p>

                    @if ($booking->expires_at)
                        <p class="ts-cd" x-data="countdown('{{ $booking->expires_at->toIso8601String() }}')">
                            Sisa waktu <b x-text="label"></b>
                        </p>
                    @endif

                    <div class="ts-pay">
                        <div>
                            <small>Transfer ke</small>
                            <b>{{ \App\Models\Booking::PAYMENT['bank'] }} {{ \App\Models\Booking::PAYMENT['number'] }}</b>
                            <span>a.n. {{ \App\Models\Booking::PAYMENT['holder'] }}</span>
                        </div>
                        <div>
                            <small>Jumlah yang harus dibayar</small>
                            <b class="neon">{{ $money($booking->total_price) }}</b>
                            <span>Sesuai total pesanan</span>
                        </div>
                    </div>

                    @if ($isOwner)
                        <form method="POST" action="{{ route('bookings.proof.upload', $booking) }}" enctype="multipart/form-data">
                            @csrf
                            <label for="payment_proof" class="ts-label">Bukti transfer (jpg atau png, maksimal 2 MB)</label>
                            <input id="payment_proof" type="file" name="payment_proof" accept="image/png,image/jpeg" required class="ts-file">
                            <button type="submit" class="sp-btn">Kirim bukti pembayaran</button>
                        </form>
                    @endif

                @elseif ($booking->status === 'menunggu_verifikasi')
                    <h3>Bukti pembayaran sedang diperiksa</h3>
                    <p>Admin akan memeriksa bukti transfermu. Halaman ini otomatis menampilkan status terbaru setiap kali dibuka.</p>
                    <a href="{{ route('bookings.proof.show', $booking) }}" target="_blank" class="sp-btn sp-btn-ghost sp-btn-sm">Lihat bukti yang dikirim</a>

                @elseif ($booking->status === 'terkonfirmasi')
                    <h3>Pesananmu terkonfirmasi</h3>
                    <p>Tunjukkan kode ini kepada petugas saat tiba di lapangan.</p>
                    <div class="ts-code">{{ $booking->code }}</div>
                    <p>{{ $booking->court->name }}, {{ $booking->play_date->locale('id')->translatedFormat('l, j F Y') }}, {{ $booking->time_range }}</p>
                    <a href="{{ route('bookings.proof.show', $booking) }}" target="_blank" class="sp-btn sp-btn-ghost sp-btn-sm">Lihat bukti pembayaran</a>

                @elseif ($booking->status === 'selesai')
                    <h3>Selesai bermain</h3>
                    <p>Terima kasih sudah menyewa lapangan. Sampai bertemu lagi.</p>
                    <a href="{{ route('courts.index') }}" class="sp-btn">Pesan lagi</a>

                @elseif ($booking->status === 'ditolak')
                    <h3>Pembayaran ditolak</h3>
                    <p>{{ $booking->admin_note ?: 'Bukti pembayaran tidak dapat diterima.' }}</p>
                    <p>Jamnya sudah dilepas. Kamu bisa memesan ulang kalau masih tersedia.</p>
                    <a href="{{ route('courts.index') }}" class="sp-btn">Cari lapangan</a>

                @else
                    <h3>Pesanan dibatalkan</h3>
                    <p>{{ $booking->admin_note ?: 'Pesanan ini sudah dibatalkan.' }}</p>
                    <a href="{{ route('courts.index') }}" class="sp-btn">Cari lapangan</a>
                @endif

                @if ($isOwner && $booking->can_cancel)
                    <div class="ts-actions">
                        <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="sp-btn sp-btn-danger sp-btn-sm">Batalkan pesanan</button>
                        </form>
                    </div>
                @endif
            </section>

            <aside class="sp-card">
                <div class="ts-row"><span>Status</span><span class="st st-{{ $booking->status }}">{{ $booking->status_label }}</span></div>
                <div class="ts-row"><span>Pemesan</span><span>{{ $booking->user->name }}</span></div>
                <div class="ts-row"><span>Lapangan</span><span>{{ $booking->court->name }}</span></div>
                <div class="ts-row"><span>Olahraga</span><span>{{ $booking->court->sport_label }}</span></div>
                <div class="ts-row"><span>Tanggal</span><span>{{ $booking->play_date->locale('id')->translatedFormat('j M Y') }}</span></div>
                <div class="ts-row"><span>Jam</span><span>{{ $booking->time_range }}</span></div>
                <div class="ts-row"><span>Durasi</span><span>{{ $booking->hours }} jam</span></div>
                <div class="ts-row"><span>Total</span><span style="color: var(--sp-neon); font-weight: 600;">{{ $money($booking->total_price) }}</span></div>
                <div class="ts-row"><span>Dibuat</span><span>{{ $booking->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</span></div>
            </aside>
        </div>
    </div>
</x-app-layout>