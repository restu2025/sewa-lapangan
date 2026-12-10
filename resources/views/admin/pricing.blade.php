<x-app-layout>
    <x-slot name="header">
        <h2>Harga dinamis</h2>
    </x-slot>

    <style>
        .pr-layout { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr); gap: 20px; align-items: start; }
        .pr-card h3 { margin: 0 0 6px; font-size: 20px; font-weight: 600; color: #fff; }
        .pr-card p { margin: 0 0 16px; color: var(--sp-muted); font-size: 15px; }
        .pr-switch { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; font-size: 16px; cursor: pointer; }
        .pr-switch input { width: 22px; height: 22px; accent-color: #C8FF00; }
        .pr-field { margin-bottom: 18px; }
        .pr-field label { display: block; margin-bottom: 8px; font-size: 14px; color: var(--sp-muted); }
        .pr-field input { max-width: 140px; }
        .pr-state { font-size: 18px; font-weight: 600; margin-bottom: 14px; }
        @media (max-width: 860px) { .pr-layout { grid-template-columns: minmax(0, 1fr); } }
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

        <div class="pr-layout">
            <section class="sp-card pr-card">
                <h3>Kenaikan di jam ramai</h3>
                <p>
                    Saat aktif, tarif otomatis naik pada jam
                    {{ sprintf('%02d.00', \App\Models\Court::PEAK_START) }} sampai {{ sprintf('%02d.00', \App\Models\Court::PEAK_END) }}.
                    Pesanan yang sudah dibuat tidak berubah harganya.
                </p>

                <div class="pr-state" style="color: {{ $on ? 'var(--sp-bad)' : 'var(--sp-muted)' }};">
                    {{ $on ? 'Surge aktif (+' . $percent . '%)' : 'Surge mati' }}
                </div>

                <form method="POST" action="{{ route('admin.pricing.update') }}">
                    @csrf
                    @method('PATCH')

                    <label class="pr-switch">
                        <input type="checkbox" name="surge_enabled" value="1" @checked($on)>
                        <span>Aktifkan harga dinamis</span>
                    </label>

                    <div class="pr-field">
                        <label for="surge_percent">Kenaikan tarif (persen)</label>
                        <input id="surge_percent" type="number" name="surge_percent" min="0" max="100" value="{{ old('surge_percent', $percent) }}" class="sp-input" required>
                    </div>

                    <button type="submit" class="sp-btn">Simpan pengaturan</button>
                </form>
            </section>

            <section class="sp-card pr-card">
                <h3>Pratinjau tarif per jam</h3>
                <p>Tarif jam biasa dan jam ramai untuk tiap lapangan, dengan persentase yang tertulis di kolom kiri.</p>

                <table class="sp-table">
                    <thead>
                        <tr><th>Lapangan</th><th>Jam biasa</th><th>Jam ramai</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($courts as $court)
                            <tr>
                                <td>{{ $court->name }}<br><span class="sp-muted" style="font-size: 13px;">{{ $court->sport_label }}</span></td>
                                <td>Rp {{ number_format($court->price_per_hour, 0, ',', '.') }}</td>
                                <td style="color: var(--sp-warn);">Rp {{ number_format(round($court->price_per_hour * (1 + $percent / 100)), 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</x-app-layout>