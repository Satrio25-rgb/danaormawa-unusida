<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Anggaran extends Model
{
    use HasFactory;

    protected $table = 'anggaran';

    protected $primaryKey = 'id_anggaran';

    /** @var list<string> */
    protected $fillable = [
        'id_ormawa',
        'id_kategori',
        'periode',
        'pagu_anggaran',
        'saldo_tersedia',
        'tanggal_mulai',
        'tanggal_akhir',
        'status_anggaran',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pagu_anggaran' => 'decimal:2',
            'saldo_tersedia' => 'decimal:2',
            'tanggal_mulai' => 'date',
            'tanggal_akhir' => 'date',
        ];
    }

    /** Periode terbaru yang belum ditutup, atau periode terbaru bila semuanya sudah ditutup. */
    public static function periodeBerjalan(): string
    {
        return (string) (static::query()->where('status_anggaran', '!=', 'selesai')->max('periode')
            ?? static::query()->max('periode'));
    }

    /** Filter periode dari query string; tanpa parameter = periode berjalan, kosong = semua. */
    public static function periodeDipilih(Request $request): string
    {
        return $request->has('periode')
            ? $request->string('periode')->toString()
            : static::periodeBerjalan();
    }

    /** @return Collection<int, string> */
    public static function daftarPeriode(): Collection
    {
        return static::query()->distinct()->orderByDesc('periode')->pluck('periode');
    }

    /**
     * Parameter URL agar halaman daftar membuka periode yang memuat data yang baru diubah.
     *
     * @return array{periode?: string}
     */
    public static function paramPeriode(?string $periode): array
    {
        return $periode === null || $periode === static::periodeBerjalan() ? [] : ['periode' => $periode];
    }

    public function ormawa(): BelongsTo
    {
        return $this->belongsTo(Ormawa::class, 'id_ormawa', 'id_ormawa');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAnggaran::class, 'id_kategori', 'id_kategori');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class, 'id_anggaran', 'id_anggaran');
    }

    public function pencairans(): HasManyThrough
    {
        return $this->hasManyThrough(
            Pencairan::class,
            Proposal::class,
            'id_anggaran',
            'id_proposal',
            'id_anggaran',
            'id_proposal'
        );
    }

    public function realokasiKeluar(): HasMany
    {
        return $this->hasMany(Realokasi::class, 'id_anggaran_asal', 'id_anggaran');
    }

    public function realokasiMasuk(): HasMany
    {
        return $this->hasMany(Realokasi::class, 'id_anggaran_tujuan', 'id_anggaran');
    }

    public function isDibekukan(): bool
    {
        return $this->status_anggaran === 'dibekukan';
    }

    public function isSelesai(): bool
    {
        return $this->status_anggaran === 'selesai';
    }

    /**
     * Nilai proposal yang masih berjalan. Proposal baru ditolak saat anggaran beku,
     * jadi pada anggaran beku isinya pasti diajukan sebelum pembekuan.
     */
    public function danaTertahanProposal(): float
    {
        return round((float) $this->proposals()
            ->whereIn('status_proposal', Proposal::BISA_DIBATALKAN)
            ->sum('nominal_pengajuan'), 2);
    }

    /** Saldo dikurangi proposal yang masih diproses; $kecuali dipakai saat proposal itu sendiri direvisi. */
    public function saldoBisaDiajukan(?Proposal $kecuali = null): float
    {
        $tertahan = $this->danaTertahanProposal() - (float) ($kecuali?->nominal_pengajuan ?? 0);

        return round(max(0.0, (float) $this->saldo_tersedia - $tertahan), 2);
    }

    public function periodeSlug(): string
    {
        return Str::slug(str_replace('/', '-', $this->periode));
    }

    public function scopeWithRingkasanKeuangan(Builder $query): Builder
    {
        return $query
            ->withSum([
                'pencairans as total_pencairan_berhasil' => fn (Builder $q) => $q->where('status_pencairan', 'berhasil'),
            ], 'nominal_cair')
            ->withSum([
                'realokasiMasuk as total_realokasi_masuk' => fn (Builder $q) => $q->where('status_realokasi', 'dieksekusi'),
            ], 'nominal_realokasi')
            ->withSum([
                'realokasiKeluar as total_realokasi_keluar' => fn (Builder $q) => $q->where('status_realokasi', 'dieksekusi'),
            ], 'nominal_realokasi');
    }

    public function getTotalRealokasiMasukAttribute(): float
    {
        if (array_key_exists('total_realokasi_masuk', $this->attributes)) {
            return round((float) ($this->attributes['total_realokasi_masuk'] ?? 0), 2);
        }

        return round((float) $this->realokasiMasuk()
            ->where('status_realokasi', 'dieksekusi')
            ->sum('nominal_realokasi'), 2);
    }

    public function getTotalRealokasiKeluarAttribute(): float
    {
        if (array_key_exists('total_realokasi_keluar', $this->attributes)) {
            return round((float) ($this->attributes['total_realokasi_keluar'] ?? 0), 2);
        }

        return round((float) $this->realokasiKeluar()
            ->where('status_realokasi', 'dieksekusi')
            ->sum('nominal_realokasi'), 2);
    }

    public function getRealokasiNetoAttribute(): float
    {
        return round($this->total_realokasi_masuk - $this->total_realokasi_keluar, 2);
    }

    public function getPaguEfektifAttribute(): float
    {
        return round(max(0.0, (float) $this->pagu_anggaran + $this->realokasi_neto), 2);
    }

    public function getDanaTerpakaiAttribute(): float
    {
        if (array_key_exists('total_pencairan_berhasil', $this->attributes)) {
            $totalPencairan = (float) ($this->attributes['total_pencairan_berhasil'] ?? 0);
        } else {
            $totalPencairan = (float) $this->pencairans()
                ->where('status_pencairan', 'berhasil')
                ->sum('nominal_cair');
        }

        if ($totalPencairan > 0) {
            return round($totalPencairan, 2);
        }

        return round(max(0.0, $this->pagu_efektif - (float) $this->saldo_tersedia), 2);
    }

    public function getPersentaseSerapanAttribute(): float
    {
        $pagu = (float) $this->pagu_anggaran;

        if ($pagu <= 0) {
            return 0.0;
        }

        return round(($this->dana_terpakai / $pagu) * 100, 2);
    }
}
