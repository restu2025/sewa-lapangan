@php
    $tag = $tag ?? 'h3';
    $height = $height ?? 150;
    $fit = $fit ?? 'slice';
    $photo = $court->photo_url;

    [$bg, $line] = [
        'futsal' => ['#0F3D2E', '#C8FF00'],
        'badminton' => ['#0C3A57', '#7DE3F4'],
        'basket' => ['#4A2A0C', '#FFC46B'],
        'minisoccer' => ['#0E4023', '#9BF3B6'],
    ][$court->sport] ?? ['#1A2033', '#C8FF00'];
@endphp

@once
    <style>
        .ca { position: relative; overflow: hidden; width: 100%; }
        .ca svg, .ca img { position: absolute; inset: 0; width: 100%; height: 100%; }
        .ca img { object-fit: cover; }
        .ca-text { position: absolute; left: 14px; right: 14px; bottom: 12px; display: flex; flex-direction: column; align-items: flex-start; gap: 6px; }
        .ca-tag { font-size: 12px; font-weight: 600; padding: 3px 10px; border-radius: 999px; background: rgba(11, 15, 26, 0.78); }
        .ca-name { margin: 0; font-size: 22px; font-weight: 600; line-height: 1.2; color: #fff; padding: 3px 12px; border-radius: 10px; background: rgba(11, 15, 26, 0.78); }
    </style>
@endonce

<div class="ca" style="height: {{ $height }}px; background: {{ $bg }};">
    @if ($photo)
        <img src="{{ $photo }}" alt="Foto {{ $court->name }}" loading="lazy">
    @else
        <svg viewBox="0 0 400 200" preserveAspectRatio="xMidYMid {{ $fit }}" fill="none" stroke="{{ $line }}" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
            @if ($court->sport === 'badminton')
                <rect x="60" y="20" width="280" height="160" fill="{{ $line }}" fill-opacity="0.07" />
                <path d="M60 34h280M60 166h280" />
                <path d="M68 20v160M332 20v160" />
                <path d="M145 20v160M255 20v160" />
                <path d="M60 100h85M255 100h85" />
                <path d="M200 10v180" stroke-width="5" stroke-dasharray="5 4" />
            @elseif ($court->sport === 'basket')
                <rect x="20" y="20" width="360" height="160" fill="{{ $line }}" fill-opacity="0.07" />
                <path d="M200 20v160" />
                <circle cx="200" cy="100" r="26" />
                <rect x="20" y="65" width="72" height="70" />
                <rect x="308" y="65" width="72" height="70" />
                <path d="M92 76A24 24 0 0 1 92 124" />
                <path d="M308 76A24 24 0 0 0 308 124" />
                <path d="M20 38H50A92 92 0 0 1 50 162H20" />
                <path d="M380 38H350A92 92 0 0 0 350 162H380" />
                <circle cx="34" cy="100" r="6" />
                <circle cx="366" cy="100" r="6" />
                <circle cx="140" cy="52" r="11" fill="#F59E0B" stroke="#4A2A0C" stroke-width="2" />
            @elseif ($court->sport === 'minisoccer')
                @for ($i = 0; $i < 10; $i++)
                    @if ($i % 2)
                        <rect x="{{ $i * 40 }}" y="0" width="40" height="200" fill="#fff" fill-opacity="0.05" stroke="none" />
                    @endif
                @endfor
                <rect x="20" y="20" width="360" height="160" />
                <path d="M200 20v160" />
                <circle cx="200" cy="100" r="34" />
                <rect x="20" y="52" width="62" height="96" />
                <rect x="318" y="52" width="62" height="96" />
                <rect x="20" y="78" width="26" height="44" />
                <rect x="354" y="78" width="26" height="44" />
                <rect x="8" y="88" width="12" height="24" />
                <rect x="380" y="88" width="12" height="24" />
                <circle cx="130" cy="140" r="9" fill="#fff" stroke="none" />
                <circle cx="130" cy="140" r="3.5" fill="#0E4023" stroke="none" />
            @else
                <rect x="20" y="20" width="360" height="160" fill="{{ $line }}" fill-opacity="0.07" />
                <path d="M200 20v160" />
                <circle cx="200" cy="100" r="30" />
                <path d="M20 60A40 40 0 0 1 20 140" />
                <path d="M380 60A40 40 0 0 0 380 140" />
                <rect x="8" y="88" width="12" height="24" />
                <rect x="380" y="88" width="12" height="24" />
                <circle cx="270" cy="128" r="10" fill="#fff" stroke="none" />
                <circle cx="270" cy="128" r="4" fill="#0F3D2E" stroke="none" />
            @endif
        </svg>
    @endif

    <div class="ca-text">
        <span class="ca-tag" style="color: {{ $line }};">{{ $court->sport_label }}</span>
        <{{ $tag }} class="ca-name">{{ $court->name }}</{{ $tag }}>
    </div>
</div>