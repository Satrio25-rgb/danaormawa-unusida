<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuktiNota extends Model
{
    use HasFactory;

    protected $table = 'bukti_nota';

    protected $primaryKey = 'id_bukti_nota';

    /** @var list<string> */
    protected $fillable = [
        'id_lpj',
        'nama_file',
        'file_path',
        'keterangan',
        'nominal_nota',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal_nota' => 'decimal:2',
        ];
    }

    public function lpj(): BelongsTo
    {
        return $this->belongsTo(Lpj::class, 'id_lpj', 'id_lpj');
    }
}
