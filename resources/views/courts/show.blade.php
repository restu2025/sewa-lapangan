@php
    $dateString = $date->toDateString();
    $dateLabel = $date->locale('id')->translatedFormat('l, j F Y');
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2>{{ $court->name }}, {{ $court->sport_label }}</h2>
    </x-slot>

    <style>
        .ds-back { display: inline-block; margin: 0 0 14px; color: var(--sp-muted); text-decoration: none; font-size: 15px; }
        .ds-back:hover { color: var(--sp-neon); }
        .ds-banner { border-radius: 18px; overflow: hidden; border: 1px solid var(--sp-line); margin: 0 0 16px; }

        .ds-days { display: flex; gap: 10px; overflow-x: auto; padding: 2px 0 8px; scrollbar-width: none; }
        .ds-days::-webkit-scrollbar { display: none; }
        .ds-day { flex: none; padding: 10px 16px; border-radius: 12px; background: var(--sp-surface); border: 1px solid var(--sp-line); color: var(--sp-text); text-decoration: none; font-size: 14px; font-weight: 500; }
        .ds-day:hover { border-color: var(--sp-muted); }
        .ds-day.is-on { background: var(--sp-neon); color: var(--sp-neon-ink); border-color: var(--sp-neon); font-weight: 600; }

        .ds-layout { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr); gap: 20px; align-items: start; margin-top: 12px; }
        .ds-info { color: var(--sp-muted); font-size: 15px; margin: 0 0 16px; }
        .ds-slots { display: grid; grid-template-columns: repeat(auto-fill, minmax(124px, 1fr)); gap: 10px; }
        .ds-slot { padding: 12px 8px; border-radius: 12px; border: 1px solid var(--sp-line); background: var(--sp-surface-2); color: var(--sp-text); font: 500 15px 'Outfit', sans-serif; text-align: center; cursor: pointer; }
        .ds-slot:hover { border-color: var(--sp-neon); }
        .ds-slot.on { background: var(--sp-neon); color: var(--sp-neon-ink); border-color: var(--sp-neon); font-weight: 600; }
        .ds-slot.taken { background: transparent; border-style: dashed; color: var(--sp-muted); text-decoration: line-through; cursor: not-allowed; }
        .ds-slot.past { opacity: 0.35; cursor: not-allowed; }
        .ds-slot:disabled:hover { border-color: var(--sp-line); }
        .ds-peak { display: block; font-size: 11px; font-weight: 600; color: var(--sp-warn); }
        .ds-slot.on .ds-peak { color: var(--sp-neon-ink); }
        .ds-legend { display: flex; flex-wrap: wrap; gap: 18px; margin-top: 18px; font-size: 13px; color: var(--sp-muted); }
        .ds-legend i { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }

        .ds-sum { position: sticky; top: 80px; }
        .ds-sum h3 { margin: 0 0 14px; font-size: 20px; font-weight: 600; color: #fff; }
        .ds-row { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--sp-line); font-size: 15px; }
        .ds-row span:first-child { color: var(--sp-muted); }
        .ds-total { display: flex; justify-content: space-between; align-items: baseline; margin: 16px 0; }
        .ds-total b { font-size: 28px; font-weight: 600; color: var(--sp-neon); }
        .ds-sum .sp-btn { width: 100%; }
        .ds-sum .sp-btn:disabled { opacity: 0.35; cursor: not-allowed; filter: none; }
        .ds-note { margin: 12px 0 0; font-size: 13px; color: var(--sp-muted); }

        @media (max-width: 860px) {
            .ds-layout { grid-template-columns: minmax(0, 1fr); }
            .ds-sum { position: static; }
        }
    </style>

    <div class="sp-wrap">
        <a href="{{ route('courts.index', ['sport' => $court->sport, 'date' => $dateString]) }}" class="ds-back">Kembali ke daftar lapangan</a>

        <div class="ds-banner">
            @include('courts._art', ['court' => $court, 'height' => 170, 'tag' => 'div', 'fit' => 'meet'])
        </div>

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

        <div class="ds-days" role="navigation" aria-label="Pilih tanggal">
            @foreach ($dateOptions as $option)
                <a href="{{ route('courts.show', [$court, 'date' => $option['value']]) }}"
                   class="ds-day {{ $option['value'] === $dateString ? 'is-on' : '' }}">{{ $option['label'] }}</a>
            @endforeach
        </div>

        <form method="POST" action="{{ route('bookings.store') }}"
              x-data="{
                  start: null,
                  end: null,
                  prices: {{ \Illuminate\Support\Js::from($prices) }},
                  max: 4,
                  pick(h) {
                      if (this.start === null) { this.start = h; this.end = h; return; }
                      if (this.start === h && this.end === h) { this.start = null; this.end = null; return; }
                      if (h === this.end) { this.end = h - 1; return; }
                      if (h === this.start) { this.start = h + 1; return; }
                      if (h === this.end + 1 && (h - this.start + 1) <= this.max) { this.end = h; return; }
                      if (h === this.start - 1 && (this.end - h + 1) <= this.max) { this.start = h; return; }
                      this.start = h; this.end = h;
                  },
                  isOn(h) { return this.start !== null && h >= this.start && h <= this.end; },
                  get hours() { return this.start === null ? 0 : this.end - this.start + 1; },
                  get total() {
                      if (this.start === null) { return 0; }
                      let t = 0;
                      for (let h = this.start; h <= this.end; h++) { t += this.prices[h] || 0; }
                      return t;
                  },
                  pad(h) { return String(h).padStart(2, '0') + '.00'; },
                  money(n) { return 'Rp ' + new Intl.NumberFormat('id-ID').format(n); }
              }">
            @csrf
            <input type="hidden" name="court_id" value="{{ $court->id }}">
            <input type="hidden" name="play_date" value="{{ $dateString }}">
            <input type="hidden" name="start_hour" :value="start === null ? '' : start">
            <input type="hidden" name="end_hour" :value="end === null ? '' : end + 1">

            <div class="ds-layout">
                <div class="sp-card">
                    <p class="ds-info">
                        Lantai {{ $court->surface }}, {{ $dateLabel }}. Klik jam yang kosong, lalu klik jam di sebelahnya untuk menambah durasi (maksimal 4 jam).
                    </p>

                    <div class="ds-slots">
                        @foreach ($slots as $slot)
                            @php
                                $h = $slot['hour'];
                                $isPeak = $surgeOn && \App\Models\Court::isPeakHour($h);
                            @endphp

                            @if ($slot['state'] === 'free')
                                <button type="button" class="ds-slot" :class="isOn({{ $h }}) ? 'on' : ''" @click="pick({{ $h }})">
                                    {{ sprintf('%02d.00', $h) }} - {{ sprintf('%02d.00', $h + 1) }}
                                    @if ($isPeak)
                                        <small class="ds-peak">Jam ramai +{{ $surgePercent }}%</small>
                                    @endif
                                </button>
                            @else
                                <button type="button" class="ds-slot {{ $slot['state'] }}" disabled>
                                    {{ sprintf('%02d.00', $h) }} - {{ sprintf('%02d.00', $h + 1) }}
                                </button>
                            @endif
                        @endforeach
                    </div>

                    <div class="ds-legend">
                        <span><i style="background: var(--sp-surface-2); border: 1px solid var(--sp-line);"></i>Kosong</span>
                        <span><i style="background: var(--sp-neon);"></i>Pilihanmu</span>
                        <span><i style="border: 1px dashed var(--sp-muted);"></i>Sudah dipesan</span>
                        <span><i style="background: var(--sp-surface-2); opacity: 0.35;"></i>Sudah lewat</span>
                    </div>
                </div>

                <aside class="sp-card ds-sum">
                    <h3>Ringkasan pesanan</h3>

                    <div class="ds-row"><span>Lapangan</span><span>{{ $court->name }}</span></div>
                    <div class="ds-row"><span>Tanggal</span><span>{{ $date->locale('id')->translatedFormat('j M Y') }}</span></div>
                    <div class="ds-row">
                        <span>Jam</span>
                        <span x-text="start === null ? 'Belum dipilih' : pad(start) + ' - ' + pad(end + 1)"></span>
                    </div>
                    <div class="ds-row"><span>Durasi</span><span x-text="hours + ' jam'"></span></div>
                    <div class="ds-row"><span>Tarif dasar</span><span>Rp {{ number_format($court->price_per_hour, 0, ',', '.') }} per jam</span></div>

                    @if ($surgeOn)
                        <div class="ds-row">
                            <span>Jam ramai</span>
                            <span>{{ sprintf('%02d.00', \App\Models\Court::PEAK_START) }} - {{ sprintf('%02d.00', \App\Models\Court::PEAK_END) }}, naik {{ $surgePercent }}%</span>
                        </div>
                    @endif

                    <div class="ds-total">
                        <span class="sp-muted">Total</span>
                        <b x-text="money(total)"></b>
                    </div>

                    <button type="submit" class="sp-btn" :disabled="hours === 0">Pesan sekarang</button>
                    <p class="ds-note">Bayar dalam 1 jam setelah memesan. Kalau tidak, pesanan batal otomatis dan jamnya kembali kosong.</p>
                </aside>
            </div>
        </form>
    </div>
</x-app-layout>