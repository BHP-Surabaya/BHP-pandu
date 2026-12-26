<?php

namespace App\Models;

use App\Services\WorkingDaySlaService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    use HasFactory;

    public const DEFAULT_TARIF_PNBP = 500000;

    protected $fillable = [
        'permohonan_id',
        'nomor_voucher',
        'ntpn',
        'nominal',
        'status_pembayaran',
        'tanggal_bayar',
        'verified_at',
        'auto_verified_overdue',
        'file_voucher',
        'kadaluarsa_pada',
        'catatan',
        'reminder_sent_at',
        'reminder_count',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_bayar' => 'date',
            'verified_at' => 'datetime',
            'auto_verified_overdue' => 'boolean',
            'kadaluarsa_pada' => 'datetime',
            'nominal' => 'integer',
            'reminder_sent_at' => 'datetime',
            'reminder_count' => 'integer',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    /**
     * Check if the voucher / PNBP is paid.
     */
    public function isLunas(): bool
    {
        return in_array($this->status_pembayaran, ['lunas', 'sudah_bayar'], true);
    }

    /**
     * Check if the voucher / PNBP exceeded Bendahara's 14 calendar days deadline (kebobolan / tanggung jawab Bendahara).
     */
    public function isKadaluarsa(): bool
    {
        if ((bool) $this->auto_verified_overdue || $this->status_pembayaran === 'kadaluarsa') {
            return true;
        }

        if ($this->isLunas()) {
            return false;
        }

        $startAt = $this->permohonan?->created_at ?? $this->created_at;
        if ($startAt && WorkingDaySlaService::elapsedWorkingDays($startAt) > WorkingDaySlaService::BENDAHARA_WORKING_DAYS) {
            return true;
        }

        if ($this->kadaluarsa_pada && $this->kadaluarsa_pada->isPast()) {
            return true;
        }

        return false;
    }

    /**
     * Calculate remaining calendar days in Bendahara's 14-calendar-day verification deadline.
     */
    public function sisaHariSla(): int
    {
        if ($this->isLunas() || $this->auto_verified_overdue) {
            return 0;
        }

        $startAt = $this->permohonan?->created_at ?? $this->created_at;
        if (! $startAt) {
            return WorkingDaySlaService::BENDAHARA_WORKING_DAYS;
        }

        return WorkingDaySlaService::computeWorkingDaySla($startAt, WorkingDaySlaService::BENDAHARA_WORKING_DAYS)['sla_hari_tersisa'];
    }

    /**
     * Resolve voucher nominal using default Pembukaan Wasiat Tertutup PNBP tariff.
     */
    public static function resolveNominal(?self $voucher): int
    {
        return (int) ($voucher?->nominal ?: self::DEFAULT_TARIF_PNBP);
    }

    /**
     * Format nominal to IDR Rupiah currency.
     */
    public function getFormattedNominalAttribute(): string
    {
        return 'Rp '.number_format($this->nominal ?? 0, 0, ',', '.');
    }
}
