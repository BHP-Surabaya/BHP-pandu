<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SidangRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'permohonan_id',
        'room_code',
        'guest_token',
        'guest_access_enabled',
        'status',
        'host_user_id',
        'started_at',
        'ended_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'guest_access_enabled' => 'boolean',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * Temukan atau buat ruang sidang virtual untuk permohonan tertentu.
     */
    public static function firstOrCreateForPermohonan(Permohonan $permohonan, ?User $host = null): self
    {
        $existing = self::where('permohonan_id', $permohonan->id)->first();
        if ($existing) {
            return $existing;
        }

        return self::create([
            'permohonan_id' => $permohonan->id,
            'room_code' => 'BHP-SBY-'.strtoupper(Str::random(6)),
            'guest_token' => Str::random(48),
            'guest_access_enabled' => true,
            'status' => 'menunggu',
            'host_user_id' => $host?->id,
        ]);
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(SidangParticipant::class);
    }

    public function signals(): HasMany
    {
        return $this->hasMany(SidangSignal::class);
    }

    public function recordings(): HasMany
    {
        return $this->hasMany(SidangRecording::class)->latest();
    }
}
