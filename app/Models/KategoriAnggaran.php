<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriAnggaran extends Model
{
    use HasFactory;

    protected $table = 'kategori_anggaran';

    protected $primaryKey = 'id_kategori';

    /** @var list<string> */
    protected $fillable = [
        'nama_kategori',
        'default_pagu',
        'deskripsi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_pagu' => 'decimal:2',
        ];
    }

    public function anggarans(): HasMany
    {
        return $this->hasMany(Anggaran::class, 'id_kategori', 'id_kategori');
    }
}
