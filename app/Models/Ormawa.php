<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ormawa extends Model
{
    use HasFactory;

    protected $table = 'ormawa';

    protected $primaryKey = 'id_ormawa';

    public const JENIS = ['HIMA', 'UKM', 'BEM Fakultas', 'BEM Univ', 'DPM', 'KPU'];

    /** @var list<string> */
    protected $fillable = [
        'nama_ormawa',
        'jenis_ormawa',
        'status_aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'id_ormawa', 'id_ormawa');
    }

    public function anggarans(): HasMany
    {
        return $this->hasMany(Anggaran::class, 'id_ormawa', 'id_ormawa');
    }

    public function anggaranAktif(): HasOne
    {
        return $this->hasOne(Anggaran::class, 'id_ormawa', 'id_ormawa')
            ->latestOfMany('id_anggaran');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class, 'id_ormawa', 'id_ormawa');
    }

    public function isDilarangRealokasi(): bool
    {
        $jenis = strtolower(trim($this->jenis_ormawa));
        $nama = strtolower(trim($this->nama_ormawa));

        return in_array($jenis, ['dpm', 'bem univ', 'bem universitas'], true)
            || str_contains($nama, 'dpm')
            || str_contains($nama, 'bem universitas');
    }
}
