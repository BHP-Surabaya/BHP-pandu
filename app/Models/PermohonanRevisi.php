<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermohonanRevisi extends Model
{
    use HasFactory;

    protected $fillable = [
        'permohonan_id',
        'user_id',
        'revisi_ke',
        'alasan_revisi',
        'diminta_oleh',
        'catatan_pemohon',
        'data_sebelum_revisi',
        'data_sesudah_revisi',
        'dokumen_sebelum_revisi',
        'dokumen_revisi_baru',
        'submitted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revisi_ke' => 'integer',
            'data_sebelum_revisi' => 'array',
            'data_sesudah_revisi' => 'array',
            'dokumen_sebelum_revisi' => 'array',
            'dokumen_revisi_baru' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
