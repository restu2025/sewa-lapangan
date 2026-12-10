@php
    $dateString = $date->toDateString();
    $dateLabel = $date->locale('id')->translatedFormat('l, j F Y');
    $hasFilter = $sport || $search !== '';
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2>Jelajah & sewa</h2>
    </x-slot>

    <style>
        .jl-chips { display: flex; gap: 10px; overflow-x: auto; padding: 4px 0 6px; scrollbar-width: none; }
        .jl-chips::-webkit-scrollbar { display: none; }
        .jl-chip { flex: none; padding: 10px 20px; border-radius: 14px; background: var(--sp-surface); border: 1px solid var(--sp-line); color: var(--sp-text); text-decoration: none; font-weight: 500; font-size: 15px; }
        .jl-chip:hover { border-color: var(--sp-muted); }
        .jl-chip.is-on { background: var(--sp-neon); color: var(--sp-neon-ink); border-color: var(--sp-neon); font-weight: 600; }

        .jl-filter { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr) auto; gap: 12px; margin: 18px 0 22px; }
        .jl-input { width: 100%; background: var(--sp-surface); border: 1px solid var(--sp-line); border-radius: 12px; color: var(--sp-text); padding: 12px 14px; font: 400 15px 'Outfit', sans-serif; }
        .jl-input:focus { outline: 2px solid var(--sp-neon); outline-offset: 1px; }
        .jl-input option { background: #131826; color: #E9EDF5; }

        .jl-count { margin: 0 0 14px; color: var(--sp-muted); font-size: 15px; }
        .jl-count strong { color: var(--sp-text); font-weight: 600; }

        .jl-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .jl-card { background: var(--sp-surface); border: 1px solid var(--sp-line); border-radius: 18px; overflow: hidden; display: flex; flex-direction: column; }
        .jl-body { padding: 16px 20px 20px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
        .jl-body .sub { color: var(--sp-muted); font-size: 14px; }
        .jl-body .desc { color: #B5BED2; font-size: 14px; margin: 4px 0 0; }
        .jl-foot { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: auto; padding-top: 16px; border-top: 1px solid var(--sp-line); }
        .jl-price small { display: block; color: var(--sp-muted); font-size: 12px; }
        .jl-price b { font-size: 22px; color: var(--sp-neon); font-weight: 600; }
        .jl-price span { color: var(--sp-muted); font-size: 14px; }
        .jl-free { font-size: 13px; font-weight: 600; margin: 10px 0 0; }

        .jl-empty { text-align: center; padding: 48px 20px; }
        .jl-empty h3 { margin: 0 0 6px; font-size: 22px; color: #fff; }

        @media (max-width: 1100px) { .jl-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 640px) {
            .jl-grid { grid-template-columns: minmax(0, 1fr); }
            .jl-filter { grid-template-columns: minmax(0, 1fr); }
        }
    </style>

    <div class="sp-wrap">
        <div class="jl-chips" role="navigation" aria-label="Pilih olahraga">
            <a href="{{ route('courts.index', array_filter(['q' => $search, 'date' => $dateString])) }}"
               class="jl-chip {{ $sport ? '' : 'is-on' }}">Semua</a>

            @foreach ($sports as $key => $label)
                <a href="{{ route('courts.index', array_filter(['sport' => $key, 'q' => $search, 'date' => $dateString])) }}"
                   class="jl-chip {{ $sport === $key ? 'is-on' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('courts.index') }}" class="jl-filter">
            @if ($sport)
                <input type="hidden" name="sport" value="{{ $sport }}">
            @endif

            <input type="text" name="q" value="{{ $search }}" class="jl-input" placeholder="Cari nama atau jenis lapangan" aria-label="Cari lapangan">

            <select name="date" class="jl-input" aria-label="Tanggal bermain">
                @foreach ($dateOptions as $option)
                    <option value="{{ $option['value'] }}" @selected($option['value'] === $dateString)>{{ $option['label'] }}</option>
                @endforeach
            </select>

            <button type="submit" class="sp-btn">Terapkan filter</button>
        </form>

        <p class="jl-count">
            Menampilkan <strong>{{ $courts->count() }} lapangan</strong> untuk {{ $dateLabel }}.
            @if ($hasFilter)
                <a href="{{ route('courts.index', ['date' => $dateString]) }}" style="color: var(--sp-neon);">Hapus filter</a>
            @endif
        </p>

        @if ($courts->isEmpty())
            <div class="sp-card jl-empty">
                <h3>Belum ada lapangan yang cocok</h3>
                <p class="sp-muted" style="margin: 0 0 18px;">Coba kata kunci lain atau pilih olahraga yang berbeda.</p>
                <a href="{{ route('courts.index', ['date' => $dateString]) }}" class="sp-btn">Tampilkan semua lapangan</a>
            </div>
        @else
            <div class="jl-grid">
                @foreach ($courts as $court)
                    <article class="jl-card">
                        @include('courts._art', ['court' => $court, 'height' => 150])

                        <div class="jl-body">
                            <span class="sub">Lantai {{ $court->surface }}, buka {{ sprintf('%02d.00', $court->open_hour) }} sampai {{ sprintf('%02d.00', $court->close_hour) }}</span>
                            <p class="desc">{{ $court->description }}</p>

                            @if ($court->free_hours > 0)
                                <p class="jl-free" style="color: var(--sp-ok);">{{ $court->free_hours }} jam masih kosong</p>
                            @else
                                <p class="jl-free" style="color: var(--sp-bad);">Penuh pada tanggal ini</p>
                            @endif

                            <div class="jl-foot">
                                <div class="jl-price">
                                    <small>Mulai dari</small>
                                    <b>Rp {{ number_format($court->price_per_hour, 0, ',', '.') }}</b><span>/jam</span>
                                </div>

                                <a href="{{ route('courts.show', [$court, 'date' => $dateString]) }}" class="sp-btn sp-btn-ghost">Pilih slot</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>