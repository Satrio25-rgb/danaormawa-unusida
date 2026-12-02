<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Realokasi extends Model
{
    use HasFactory;

    protected $table = 'realokasi';

    protected $primaryKey = 'id_realokasi';

    /** @var list<string> */
    protected $fillable = [
        'id_anggaran_asal',
        'id_anggaran_tujuan',
        'nominal_realokasi',
        'alasan',
        'catatan_validator',
        'status_realokasi',
        'id_pembuat',
        'id_validator',
        'tanggal_eksekusi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal_realokasi' => 'decimal:2',
            'tanggal_eksekusi' => 'datetime',
        ];
    }

    public function anggaranAsal(): BelongsTo
    {
        return $this->belongsTo(Anggaran::class, 'id_anggaran_asal', 'id_anggaran');
    }

    public function anggaranTujuan(): BelongsTo
    {
        return $this->belongsTo(Anggaran::class, 'id_anggaran_tujuan', 'id_anggaran');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pembuat', 'id_user');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_validator', 'id_user');
    }
}
