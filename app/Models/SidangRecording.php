<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SidangRecording extends Model
{
    use HasFactory;

    protected $fillable = [
        'sidang_room_id',
        'permohonan_id',
        'recorded_by_user_id',
        'upload_token',
        'title',
        'file_path',
        'mime_type',
        'file_size_bytes',
        'duration_seconds',
        'chunks_received',
        'status',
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
            'file_size_bytes' => 'integer',
            'duration_seconds' => 'integer',
            'chunks_received' => 'integer',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(SidangRoom::class, 'sidang_room_id');
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    /**
     * Format durasi rekaman ke format MM:SS atau HH:MM:SS.
     */
    public function getFormattedDurationAttribute(): string
    {
        $total = max(0, (int) $this->duration_seconds);
        $hours = intdiv($total, 3600);
        $minutes = intdiv($total % 3600, 60);
        $seconds = $total % 60;

        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        }

        return sprintf('%02d:%02d', $minutes, $seconds);
    }

    /**
     * Format ukuran berkas rekaman secara ringkas (KB/MB).
     */
    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = max(0, (int) $this->file_size_bytes);
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
