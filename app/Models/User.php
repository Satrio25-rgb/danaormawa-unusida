<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    /** @var array<string, bool> */
    protected $attributes = [
        'status_aktif' => true,
        'wajib_ganti_password' => false,
    ];

    /** @var list<string> */
    protected $fillable = [
        'nama',
        'username',
        'email',
        'password',
        'role',
        'id_ormawa',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status_aktif' => 'boolean',
            'wajib_ganti_password' => 'boolean',
        ];
    }

    public function ormawa(): BelongsTo
    {
        return $this->belongsTo(Ormawa::class, 'id_ormawa', 'id_ormawa');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class, 'id_pengaju', 'id_user');
    }

    public function pencairansDiverifikasi(): HasMany
    {
        return $this->hasMany(Pencairan::class, 'id_verifikator', 'id_user');
    }

    public function lpjsDiunggah(): HasMany
    {
        return $this->hasMany(Lpj::class, 'id_pengunggah', 'id_user');
    }

    public function realokasiDibuat(): HasMany
    {
        return $this->hasMany(Realokasi::class, 'id_pembuat', 'id_user');
    }

    public function realokasiDivalidasi(): HasMany
    {
        return $this->hasMany(Realokasi::class, 'id_validator', 'id_user');
    }

    public function notifikasis(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_user', 'id_user');
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function unreadNotifikasiCount(): int
    {
        return $this->notifikasis()->where('status_baca', false)->count();
    }

    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim($this->nama)) ?: [];
        $initials = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials !== '' ? $initials : 'US';
    }
}
