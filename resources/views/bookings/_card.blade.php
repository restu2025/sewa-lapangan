<article class="tk-card {{ in_array($booking->status, ['batal', 'ditolak', 'selesai']) ? 'is-past' : '' }}">
    <div class="tk-date">
        <b>{{ $booking->play_date->format('d') }}</b>
        <span>{{ $booking->play_date->locale('id')->translatedFormat('M Y') }}</span>
    </div>

    <div class="tk-main">
        <div>
            <h4>{{ $booking->court->name }}</h4>
            <p>{{ $booking->court->sport_label }}, {{ $booking->time_range }}</p>
            <p>Kode {{ $booking->code }}</p>
        </div>

        <div class="tk-right">
            <span class="st st-{{ $booking->status }}">{{ $booking->status_label }}</span>
            <span class="tk-price">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>

            @if ($booking->status === 'menunggu_bayar' && $booking->expires_at)
                <p class="tk-cd" x-data="countdown('{{ $booking->expires_at->toIso8601String() }}')">
                    Bayar dalam <b x-text="label"></b>
                </p>
            @endif

            <a href="{{ route('bookings.show', $booking) }}" class="sp-btn sp-btn-ghost sp-btn-sm">
                {{ $booking->status === 'menunggu_bayar' ? 'Bayar sekarang' : 'Lihat tiket' }}
            </a>
        </div>
    </div>
</article>