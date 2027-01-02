<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lpj extends Model
{
    use HasFactory;

    protected $table = 'lpj';

    protected $primaryKey = 'id_lpj';

    /** @var list<string> */
    protected $fillable = [
        'id_proposal',
        'total_realisasi',
        'file_lpj',
        'file_lpj_publik',
        'file_nota',
        'catatan_verifikasi',
        'status_lpj',
        'id_pengunggah',
        'tanggal_upload',
        'sisa_disetor_pada',
        'id_penerima_sisa',
        'nama_penerima_sisa',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_realisasi' => 'decimal:2',
            'tanggal_upload' => 'datetime',
            'sisa_disetor_pada' => 'datetime',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'id_proposal', 'id_proposal');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengunggah', 'id_user');
    }

    /** Dana cair yang tidak terpakai menurut LPJ. */
    public function sisaDana(): float
    {
        $danaCair = (float) ($this->proposal?->pencairan?->nominal_cair ?? 0);

        return round(max(0.0, $danaCair - (float) $this->total_realisasi), 2);
    }

    public function buktiNotas(): HasMany
    {
        return $this->hasMany(BuktiNota::class, 'id_lpj', 'id_lpj');
    }
}
