<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SidangSignal extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'sidang_room_id',
        'from_peer_id',
        'to_peer_id',
        'type',
        'payload',
        'created_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(SidangRoom::class, 'sidang_room_id');
    }
}
