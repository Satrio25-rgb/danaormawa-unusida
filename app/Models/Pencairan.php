<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pencairan extends Model
{
    use HasFactory;

    protected $table = 'pencairan';

    protected $primaryKey = 'id_pencairan';

    /** @var list<string> */
    protected $fillable = [
        'id_proposal',
        'nominal_cair',
        'tanggal_cair',
        'metode_pencairan',
        'status_pencairan',
        'id_verifikator',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal_cair' => 'decimal:2',
            'tanggal_cair' => 'date',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class, 'id_proposal', 'id_proposal');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_verifikator', 'id_user');
    }
}
