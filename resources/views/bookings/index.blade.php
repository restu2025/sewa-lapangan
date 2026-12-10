<x-app-layout>
    <x-slot name="header">
        <h2>Tiket & riwayat</h2>
    </x-slot>

    <style>
        .tk-title { margin: 24px 0 12px; font-size: 20px; font-weight: 600; color: #fff; }
        .tk-title.first { margin-top: 4px; }
        .tk-card { display: flex; background: var(--sp-surface); border: 1px solid var(--sp-line); border-radius: 18px; overflow: hidden; margin-bottom: 14px; }
        .tk-card.is-past { opacity: 0.72; }
        .tk-date { flex: none; width: 96px; display: flex; flex-direction: column; align-items: center; justify-content: center; background: rgba(200, 255, 0, 0.08); border-right: 1px dashed var(--sp-line); padding: 16px 8px; }
        .tk-date b { font-size: 34px; line-height: 1; color: var(--sp-neon); font-weight: 600; }
        .tk-date span { font-size: 14px; color: var(--sp-muted); margin-top: 4px; }
        .tk-main { flex: 1; min-width: 0; padding: 16px 20px; display: flex; flex-wrap: wrap; gap: 12px 24px; align-items: center; justify-content: space-between; }
        .tk-main h4 { margin: 0; font-size: 20px; color: #fff; font-weight: 600; }
        .tk-main p { margin: 3px 0 0; color: var(--sp-muted); font-size: 14px; }
        .tk-right { display: flex; flex-direction: column; gap: 8px; align-items: flex-end; }
        .tk-right p.tk-cd { margin: 0; color: #FBBF24; font-size: 13px; }
        .tk-price { font-size: 20px; font-weight: 600; color: #fff; }
        .tk-empty { text-align: center; padding: 40px 20px; }
        .tk-empty p { color: var(--sp-muted); margin: 6px 0 18px; }
        @media (max-width: 560px) {
            .tk-date { width: 72px; }
            .tk-right { align-items: flex-start; }
        }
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

        <h3 class="tk-title first">Tiket aktif</h3>

        @forelse ($active as $booking)
            @include('bookings._card')
        @empty
            <div class="sp-card tk-empty">
                <h4 style="margin:0; font-size:22px; color:#fff;">Belum ada tiket aktif</h4>
                <p>Pesan jam bermain, dan tiketmu muncul di sini lengkap dengan statusnya.</p>
                <a href="{{ route('courts.index') }}" class="sp-btn">Cari lapangan</a>
            </div>
        @endforelse

        @if ($history->isNotEmpty())
            <h3 class="tk-title">Riwayat</h3>

            @foreach ($history as $booking)
                @include('bookings._card')
            @endforeach
        @endif
    </div>
</x-app-layout>