<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dokumen extends Model
{
    use HasFactory;

    protected $fillable = [
        'permohonan_id',
        'jenis_dokumen',
        'file_path',
        'original_name',
        'sudah_barcode',
        'status',
        'is_revisi',
        'revisi_ke',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sudah_barcode' => 'boolean',
            'is_revisi' => 'boolean',
            'revisi_ke' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }
}
