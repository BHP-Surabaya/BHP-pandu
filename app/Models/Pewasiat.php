<?php

namespace App\Models;

use App\Casts\EncryptedNik;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pewasiat extends Model
{
    use HasFactory;

    protected $fillable = [
        'permohonan_id',
        'nama_lengkap',
        'dahulu_bernama',
        'ganti_nama',
        'alias',
        'beda_nama',
        'nik',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'tempat_tinggal_terakhir',
        'nomor_akta_ganti_nama',
        'tempat_kematian',
        'tanggal_kematian',
        'nomor_akta_kematian',
        'tanggal_akta_kematian',
        'pejabat_pembuat_akta_kematian',
        'nomor_surat_dpw',
        'tanggal_surat_dpw',
        'status_pencatatan',
        'nomor_akta_penyimpanan',
        'tanggal_akta_penyimpanan',
        'nama_notaris',
        'kedudukan_notaris',
        'status_kawin',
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
            'tanggal_kematian' => 'date',
            'tanggal_akta_kematian' => 'date',
            'tanggal_surat_dpw' => 'date',
            'tanggal_akta_penyimpanan' => 'date',
        ];
    }

    /**
     * Get the permohonan that owns the pewasiat.
     */
    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    /**
     * Get the pasangans for the pewasiat.
     */
    public function pasangans(): HasMany
    {
        return $this->hasMany(Pasangan::class);
    }

    /**
     * Determine whether pewasiat has ganti nama or beda nama recorded.
     */
    public function hasPerbedaanNama(): bool
    {
        return filled($this->ganti_nama)
            || filled($this->beda_nama)
            || filled($this->dahulu_bernama)
            || filled($this->alias);
    }

    /**
     * Determine whether any spouse is marked as deceased.
     */
    public function hasDeceasedPasangan(): bool
    {
        return $this->pasangans->contains(fn (Pasangan $pasangan): bool => $pasangan->isMeninggal());
    }

    /**
     * Determine whether any child is marked as deceased.
     */
    public function hasDeceasedAnak(): bool
    {
        return $this->ahliWaris->contains(fn (AhliWaris $anak): bool => $anak->isMeninggal());
    }

    /**
     * Get the ahli waris (anak) for the pewasiat.
     */
    public function ahliWaris(): HasMany
    {
        return $this->hasMany(AhliWaris::class);
    }
}
