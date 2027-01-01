<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JejakPersetujuan extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'jejak_persetujuan';

    protected $primaryKey = 'id_jejak';

    /** @var list<string> */
    protected $fillable = [
        'id_proposal',
        'jenis',
        'keputusan',
        'catatan',
        'id_verifikator',
        'nama_verifikator',
        'peran_verifikator',
    ];

    public static function catat(int $idProposal, string $jenis, string $keputusan, ?string $catatan, User $verifikator): self
    {
        return self::create([
            'id_proposal' => $idProposal,
            'jenis' => $jenis,
            'keputusan' => $keputusan,
            'catatan' => $catatan,
            'id_verifikator' => $verifikator->id_user,
            'nama_verifikator' => $verifikator->nama,
            'peran_verifikator' => $verifikator->role,
        ]);
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'id_proposal', 'id_proposal');
    }
}
