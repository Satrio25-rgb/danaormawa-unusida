<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Proposal extends Model
{
    use HasFactory;

    /** Status sebelum dana cair; proposal pada status ini masih menahan saldo. */
    public const BISA_DIBATALKAN = ['diajukan', 'revisi', 'disetujui'];

    protected $table = 'proposal';

    protected $primaryKey = 'id_proposal';

    /** @var list<string> */
    protected $fillable = [
        'id_ormawa',
        'id_anggaran',
        'judul_kegiatan',
        'tanggal_kegiatan',
        'nominal_pengajuan',
        'deskripsi',
        'file_proposal',
        'catatan_revisi',
        'status_proposal',
        'id_pengaju',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_kegiatan' => 'date',
            'nominal_pengajuan' => 'decimal:2',
        ];
    }

    public function ormawa(): BelongsTo
    {
        return $this->belongsTo(Ormawa::class, 'id_ormawa', 'id_ormawa');
    }

    public function anggaran(): BelongsTo
    {
        return $this->belongsTo(Anggaran::class, 'id_anggaran', 'id_anggaran');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengaju', 'id_user');
    }

    public function pencairan(): HasOne
    {
        return $this->hasOne(Pencairan::class, 'id_proposal', 'id_proposal');
    }

    public function lpj(): HasOne
    {
        return $this->hasOne(Lpj::class, 'id_proposal', 'id_proposal');
    }

    public function pembatalanPencairan(): HasMany
    {
        return $this->hasMany(PembatalanPencairan::class, 'id_proposal', 'id_proposal')
            ->orderBy('id_pembatalan');
    }

    public function jejakPersetujuan(): HasMany
    {
        return $this->hasMany(JejakPersetujuan::class, 'id_proposal', 'id_proposal')
            ->orderBy('id_jejak');
    }
}
