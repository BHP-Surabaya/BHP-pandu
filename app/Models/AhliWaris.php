<?php

namespace App\Models;

use App\Casts\EncryptedNik;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AhliWaris extends Model
{
    use HasFactory;

    protected $table = 'ahli_waris';

    protected $fillable = [
        'pewasiat_id',
        'nama_lengkap',
        'status_kehidupan',
        'nik',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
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
        ];
    }

    /**
     * Determine whether this child is deceased.
     */
    public function isMeninggal(): bool
    {
        return $this->status_kehidupan === 'meninggal';
    }

    /**
     * Get the pewasiat that owns the ahli waris.
     */
    public function pewasiat(): BelongsTo
    {
        return $this->belongsTo(Pewasiat::class);
    }
}
