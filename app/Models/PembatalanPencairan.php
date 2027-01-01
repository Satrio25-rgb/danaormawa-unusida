<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembatalanPencairan extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'pembatalan_pencairan';

    protected $primaryKey = 'id_pembatalan';

    /** @var list<string> */
    protected $fillable = [
        'id_proposal',
        'nominal_cair',
        'tanggal_cair',
        'metode_pencairan',
        'id_verifikator',
        'nama_verifikator',
        'dicairkan_pada',
        'alasan',
        'id_pembatal',
        'nama_pembatal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal_cair' => 'decimal:2',
            'tanggal_cair' => 'date',
            'dicairkan_pada' => 'datetime',
        ];
    }
}
