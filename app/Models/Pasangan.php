<?php

namespace App\Models;

use App\Casts\EncryptedNik;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pasangan extends Model
{
    use HasFactory;

    protected $fillable = [
        'pewasiat_id',
        'nama_lengkap',
        'status_kehidupan',
        'nik',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'tempat_kawin',
        'tanggal_kawin',
        'bukti_perkawinan',
        'nomor_bukti_perkawinan',
        'tanggal_bukti_perkawinan',
        'pejabat_pembuat_bukti',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nik' => EncryptedNik::class,
            'tanggal_lahir' => 'date',
            'tanggal_kawin' => 'date',
            'tanggal_bukti_perkawinan' => 'date',
        ];
    }

    /**
     * Determine whether this spouse is deceased.
     */
    public function isMeninggal(): bool
    {
        return $this->status_kehidupan === 'meninggal';
    }

    /**
     * Get the pewasiat that owns the pasangan.
     */
    public function pewasiat(): BelongsTo
    {
        return $this->belongsTo(Pewasiat::class);
    }
}
