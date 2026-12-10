<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    public const STATUS_LABELS = [
        'menunggu_bayar' => 'Menunggu pembayaran',
        'menunggu_verifikasi' => 'Menunggu verifikasi',
        'terkonfirmasi' => 'Terkonfirmasi',
        'selesai' => 'Selesai',
        'batal' => 'Dibatalkan',
        'ditolak' => 'Ditolak',
    ];

    public const PAYMENT = [
        'bank' => 'DANA',
        'number' => '082267876614',
        'holder' => 'Sewa Lapangan',
    ];

    protected $fillable = [
        'code', 'user_id', 'court_id', 'play_date', 'start_hour', 'end_hour',
        'total_price', 'status', 'expires_at', 'payment_proof', 'admin_note',
    ];

    protected function casts(): array
    {
        return [
            'play_date' => 'date',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getStartsAtAttribute(): Carbon
    {
        return $this->play_date->copy()->setTime($this->start_hour, 0);
    }

    public function getEndsAtAttribute(): Carbon
    {
        return $this->play_date->copy()->setTime($this->end_hour, 0);
    }

    public function getTimeRangeAttribute(): string
    {
        return sprintf('%02d.00 - %02d.00', $this->start_hour, $this->end_hour);
    }

    public function getHoursAttribute(): int
    {
        return $this->end_hour - $this->start_hour;
    }

    // Menunggu bayar dan menunggu verifikasi boleh dibatalkan.
    // Yang sudah terkonfirmasi hanya boleh dibatalkan lebih dari 24 jam sebelum main.
    public function getCanCancelAttribute(): bool
    {
        return match ($this->status) {
            'menunggu_bayar', 'menunggu_verifikasi' => true,
            'terkonfirmasi' => $this->starts_at->gt(now()->addHours(24)),
            default => false,
        };
    }

    // Pesanan yang masih menahan jam: sudah dibayar atau diverifikasi,
    // atau menunggu bayar tetapi belum lewat batas waktu.
    public function scopeBlocking(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereIn('status', ['menunggu_verifikasi', 'terkonfirmasi', 'selesai'])
              ->orWhere(function ($w) {
                  $w->where('status', 'menunggu_bayar')
                    ->where('expires_at', '>', now());
              });
        });
    }

    // Dipanggil sebelum menampilkan data, supaya status selalu mutakhir:
    // 1) belum dibayar sampai batas waktu menjadi batal,
    // 2) yang sudah lewat jam mainnya menjadi selesai.
    public static function expireStale(): void
    {
        static::where('status', 'menunggu_bayar')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'batal', 'admin_note' => 'Tidak dibayar sampai batas waktu.']);

        static::where('status', 'terkonfirmasi')
            ->where(function ($q) {
                $q->whereDate('play_date', '<', today()->toDateString())
                  ->orWhere(function ($w) {
                      $w->whereDate('play_date', today()->toDateString())
                        ->where('end_hour', '<=', now()->hour);
                  });
            })
            ->update(['status' => 'selesai']);
    }
}