<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUSES = [
        'aktif' => 'Aktif',
        'nonaktif' => 'Nonaktif',
        'lulus' => 'Lulus',
    ];

    public const SORTABLE_COLUMNS = ['nama', 'nis', 'kelas', 'paket', 'status', 'tahun_ajaran', 'created_at'];

    protected $fillable = [
        'nis', 'nisn', 'nik', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir',
        'alamat', 'telepon', 'nama_ayah', 'nama_ibu', 'nama_wali', 'asal_sekolah',
        'paket', 'kelas', 'tahun_ajaran', 'status', 'tahun_lulus', 'last_promotion_year', 'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'kelas' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Aturan paket ditegakkan di backend: paket selalu mengikuti kelas.
        static::saving(function (Student $student) {
            if ($student->kelas) {
                $student->paket = self::paketForKelas((int) $student->kelas);
            }
        });
    }

    public static function paketForKelas(int $kelas): string
    {
        return $kelas <= 9 ? 'B' : 'C';
    }

    public static function resolveGraduationYear(string $status, string $tahunAjaran, ?string $tahunLulus = null): ?string
    {
        return $status === 'lulus' ? ($tahunLulus ?: $tahunAjaran) : null;
    }

    /** @return array{0: string, 1: string} */
    public static function resolveSort(array $filters): array
    {
        $sort = in_array($filters['sort'] ?? null, self::SORTABLE_COLUMNS, true) ? $filters['sort'] : 'nama';
        $dir = ($filters['dir'] ?? null) === 'desc' ? 'desc' : 'asc';

        return [$sort, $dir];
    }

    public static function kelasOptions(): array
    {
        return array_merge(...array_values(config('pokjar.packages')));
    }

    public static function currentAcademicYear(): string
    {
        $now = now();
        $start = $now->month >= 7 ? $now->year : $now->year - 1;

        return $start.'/'.($start + 1);
    }

    public static function revenueMaxAge(): int
    {
        return (int) config('pokjar.revenue_max_age', 25);
    }

    public static function revenueBirthdateCutoff(): string
    {
        return now()->startOfDay()->subYearsNoOverflow(self::revenueMaxAge())->toDateString();
    }

    /* ---------------- Relations ---------------- */

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function mark(): HasOne
    {
        return $this->hasOne(StudentMark::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ClassHistory::class)->latest('id');
    }

    /* ---------------- Scopes ---------------- */

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', 'aktif');
    }

    /** Siswa aktif yang memenuhi batas usia untuk dihitung ke total pendapatan. */
    public function scopeRevenueEligible(Builder $q): Builder
    {
        return $q->where('status', 'aktif')
            ->whereNotNull('tanggal_lahir')
            ->whereDate('tanggal_lahir', '>', self::revenueBirthdateCutoff());
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';

        return $q->where(function (Builder $w) use ($like) {
            $w->where('nama', 'like', $like)
                ->orWhere('nis', 'like', $like)
                ->orWhere('nisn', 'like', $like)
                ->orWhere('nik', 'like', $like)
                ->orWhere('nama_ayah', 'like', $like)
                ->orWhere('nama_ibu', 'like', $like)
                ->orWhere('telepon', 'like', $like);
        });
    }

    /** Filter kelengkapan dokumen: lengkap | kurang | belum_lengkap | belum_tersedia */
    public function scopeDocStatus(Builder $q, ?string $status): Builder
    {
        if (! in_array($status, ['lengkap', 'kurang', 'belum_lengkap', 'belum_tersedia'], true)) {
            return $q;
        }
        $required = self::requiredDocTypes();
        $in = implode(',', array_fill(0, count($required), '?'));
        $sub = "(select count(*) from student_documents where student_documents.student_id = students.id and student_documents.type in ($in))";

        return match ($status) {
            'lengkap' => $q->whereRaw("$sub >= ?", [...$required, count($required)]),
            'kurang' => $q->whereRaw("$sub < ?", [...$required, count($required)]),
            'belum_tersedia' => $q->whereRaw("$sub = 0", $required),
            default => $q->whereRaw("$sub > 0 and $sub < ?", [...$required, ...$required, count($required)]),
        };
    }

    public function scopeIncompleteDocs(Builder $q): Builder
    {
        $required = self::requiredDocTypes();
        $in = implode(',', array_fill(0, count($required), '?'));
        $sub = "(select count(*) from student_documents where student_documents.student_id = students.id and student_documents.type in ($in))";

        return $q->whereRaw("$sub < ?", [...$required, count($required)]);
    }

    public function scopeWithDocCount(Builder $q): Builder
    {
        return $q->withCount(['documents as required_docs_count' => fn ($d) => $d->whereIn('type', self::requiredDocTypes())]);
    }

    public function scopeApplyFilters(Builder $q, array $filters): Builder
    {
        [$sort, $dir] = self::resolveSort($filters);

        return $q->search($filters['q'] ?? null)
            ->when(in_array($filters['paket'] ?? null, ['B', 'C'], true), fn ($x) => $x->where('paket', $filters['paket']))
            ->when(in_array((int) ($filters['kelas'] ?? 0), self::kelasOptions(), true), fn ($x) => $x->where('kelas', (int) $filters['kelas']))
            ->when(array_key_exists((string) ($filters['status'] ?? ''), self::STATUSES), fn ($x) => $x->where('status', $filters['status']))
            ->when(filled($filters['tahun_ajaran'] ?? null), fn ($x) => $x->where('tahun_ajaran', $filters['tahun_ajaran']))
            ->when(filter_var($filters['marked'] ?? false, FILTER_VALIDATE_BOOL), fn ($x) => $x->whereHas('mark'))
            ->docStatus($filters['doc'] ?? null)
            ->orderBy($sort, $dir)
            ->orderBy('id');
    }

    public static function requiredDocTypes(): array
    {
        return array_keys(array_filter(config('pokjar.documents'), fn ($d) => $d['required']));
    }

    /* ---------------- Accessors ---------------- */

    public function getAgeAttribute(): ?int
    {
        return $this->tanggal_lahir?->age;
    }

    public function isRevenueEligible(): bool
    {
        return $this->status === 'aktif'
            && $this->tanggal_lahir !== null
            && $this->tanggal_lahir->toDateString() > self::revenueBirthdateCutoff();
    }

    public function getRevenueExclusionReasonAttribute(): ?string
    {
        if ($this->isRevenueEligible()) {
            return null;
        }
        if ($this->status !== 'aktif') {
            return $this->status_label;
        }
        if ($this->tanggal_lahir === null) {
            return 'tanggal lahir belum diisi';
        }

        return 'usia '.$this->age.' tahun, batas < '.self::revenueMaxAge().' tahun';
    }

    public function getFeeAttribute(): int
    {
        return $this->isRevenueEligible() ? (int) config('pokjar.fees.'.$this->paket, 0) : 0;
    }

    public function getRequiredDocsCountAttribute(): int
    {
        if (array_key_exists('required_docs_count', $this->attributes)) {
            return (int) $this->attributes['required_docs_count'];
        }

        return $this->documents->whereIn('type', self::requiredDocTypes())->count();
    }

    public function getDocPercentAttribute(): int
    {
        $total = count(self::requiredDocTypes());

        return $total ? (int) round($this->required_docs_count / $total * 100) : 100;
    }

    /** lengkap | belum_lengkap | belum_tersedia */
    public function getDocStatusAttribute(): string
    {
        $c = $this->required_docs_count;

        return $c >= count(self::requiredDocTypes()) ? 'lengkap' : ($c === 0 ? 'belum_tersedia' : 'belum_lengkap');
    }

    public function getDocStatusLabelAttribute(): string
    {
        return ['lengkap' => 'Lengkap', 'belum_lengkap' => 'Belum lengkap', 'belum_tersedia' => 'Belum tersedia'][$this->doc_status];
    }

    public function getKelasLabelAttribute(): string
    {
        return 'Kelas '.$this->kelas;
    }

    public function getPaketLabelAttribute(): string
    {
        return 'Paket '.$this->paket;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}