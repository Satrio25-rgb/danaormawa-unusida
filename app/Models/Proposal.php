<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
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
            'pengingat_lpj_pada' => 'datetime',
            'terlambat_lpj_pada' => 'datetime',
            'nominal_pengajuan' => 'decimal:2',
        ];
    }

    /** Awal hari persetujuan terakhir; data lama tanpa jejak memakai tanggal pengajuan. */
    public function tanggalDisetujui(): CarbonInterface
    {
        $disetujui = $this->jejakPersetujuan()
            ->where('jenis', 'proposal')
            ->where('keputusan', 'disetujui')
            ->reorder('id_jejak', 'desc')
            ->value('created_at');

        return Carbon::parse($disetujui ?? $this->created_at)->startOfDay();
    }

    /** LPJ pertama baru bisa dikirim mulai hari kegiatan; revisi tidak dibatasi. */
    public function lpjSudahBisaDiunggah(): bool
    {
        return $this->lpj !== null || ! $this->tanggal_kegiatan->isFuture();
    }

    /** Dana sudah cair tetapi LPJ belum pernah diserahkan. */
    public function scopeMenungguLpj(Builder $query): void
    {
        $query->where('status_proposal', 'dicairkan')->whereDoesntHave('lpj');
    }

    /** Padanan SQL dari sisaHariLpj() < 0. */
    public function scopeLpjTerlambat(Builder $query): void
    {
        $batas = now()->subDays(config('anggaran.tenggat_lpj_hari'))->toDateString();

        $query->menungguLpj()
            ->whereDate('tanggal_kegiatan', '<', $batas)
            ->whereHas('pencairan', fn ($q) => $q->whereDate('tanggal_cair', '<', $batas));
    }

    /** Dihitung dari tanggal kegiatan atau tanggal cair, yang paling akhir. */
    public function tenggatLpj(): ?CarbonInterface
    {
        if ($this->pencairan === null) {
            return null;
        }

        return $this->tanggal_kegiatan
            ->max($this->pencairan->tanggal_cair)
            ->copy()
            ->startOfDay()
            ->addDays(config('anggaran.tenggat_lpj_hari'));
    }

    /** Negatif berarti terlambat; null bila LPJ tidak sedang ditunggu. */
    public function sisaHariLpj(?CarbonInterface $hariIni = null): ?int
    {
        if ($this->status_proposal !== 'dicairkan' || $this->lpj !== null) {
            return null;
        }

        $tenggat = $this->tenggatLpj();

        return $tenggat === null
            ? null
            : (int) ($hariIni ?? now())->copy()->startOfDay()->diffInDays($tenggat);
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
