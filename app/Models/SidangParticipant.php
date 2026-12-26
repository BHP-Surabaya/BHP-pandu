<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SidangParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'sidang_room_id',
        'peer_id',
        'user_id',
        'display_name',
        'role_label',
        'is_host',
        'is_guest',
        'audio_enabled',
        'video_enabled',
        'screen_sharing',
        'joined_at',
        'last_seen_at',
        'left_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_host' => 'boolean',
            'is_guest' => 'boolean',
            'audio_enabled' => 'boolean',
            'video_enabled' => 'boolean',
            'screen_sharing' => 'boolean',
            'joined_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'left_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(SidangRoom::class, 'sidang_room_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
