<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Court extends Model
{
    public const SPORTS = [
        'futsal' => 'Futsal',
        'badminton' => 'Badminton',
        'basket' => 'Basket',
        'minisoccer' => 'Mini Soccer',
    ];

    // Jam ramai: mulai 18.00 sampai sebelum 23.00
    public const PEAK_START = 18;
    public const PEAK_END = 23;

    protected $fillable = [
        'name', 'sport', 'surface', 'price_per_hour',
        'open_hour', 'close_hour', 'status', 'description',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function getSportLabelAttribute(): string
    {
        return self::SPORTS[$this->sport] ?? ucfirst($this->sport);
    }

    // Foto asli (opsional): public/images/courts/{nomor lapangan}.jpg, .png, atau .webp
    public function getPhotoUrlAttribute(): ?string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $path = "images/courts/{$this->id}.{$ext}";

            if (file_exists(public_path($path))) {
                return asset($path);
            }
        }

        return null;
    }

    public static function surgeEnabled(): bool
    {
        return Setting::get('surge_enabled', '0') === '1';
    }

    public static function surgePercent(): int
    {
        return (int) Setting::get('surge_percent', '20');
    }

    public static function isPeakHour(int $hour): bool
    {
        return $hour >= self::PEAK_START && $hour < self::PEAK_END;
    }

    // Harga tiap jam: tarif dasar, atau naik saat jam ramai kalau harga dinamis aktif.
    public function hourPrices(): array
    {
        $surge = self::surgeEnabled();
        $factor = 1 + self::surgePercent() / 100;
        $prices = [];

        for ($h = $this->open_hour; $h < $this->close_hour; $h++) {
            $prices[$h] = ($surge && self::isPeakHour($h))
                ? (int) round($this->price_per_hour * $factor)
                : (int) $this->price_per_hour;
        }

        return $prices;
    }

    public function priceForRange(int $start, int $end): int
    {
        $prices = $this->hourPrices();
        $total = 0;

        for ($h = $start; $h < $end; $h++) {
            $total += $prices[$h] ?? $this->price_per_hour;
        }

        return $total;
    }
}