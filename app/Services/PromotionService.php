<?php

namespace App\Services;

use App\Models\ClassHistory;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PromotionService
{
    /** Hitung tahun ajaran berikutnya dari string "2025/2026". */
    public static function nextYear(string $year): string
    {
        [$a, $b] = array_map('intval', explode('/', $year));

        return ($a + 1).'/'.($b + 1);
    }

    /** Tujuan kenaikan untuk kelas tertentu: [paket, kelas, tipe] */
    public static function destination(int $kelas): array
    {
        if ($kelas >= 12) {
            return ['C', 12, 'lulus'];
        }
        $next = $kelas + 1;

        return [Student::paketForKelas($next), $next, 'naik'];
    }

    /** Siswa yang boleh diproses untuk tahun ajaran tujuan tertentu (mencegah proses ganda). */
    public function eligibleQuery(string $targetYear): Builder
    {
        return Student::query()
            ->where('status', 'aktif')
            ->where(function ($q) use ($targetYear) {
                $q->whereNull('last_promotion_year')->orWhere('last_promotion_year', '!=', $targetYear);
            })
            ->where(function ($q) use ($targetYear) {
                $q->whereNull('tahun_ajaran')->orWhere('tahun_ajaran', '!=', $targetYear);
            });
    }

    /** Ringkasan per kelas: jumlah siswa siap diproses dan tujuannya. */
    public function summary(string $targetYear): array
    {
        $counts = $this->eligibleQuery($targetYear)->selectRaw('kelas, count(*) as total')->groupBy('kelas')->pluck('total', 'kelas');
        $rows = [];
        foreach (Student::kelasOptions() as $kelas) {
            [$paket, $toKelas, $tipe] = self::destination($kelas);
            $rows[] = [
                'kelas' => $kelas,
                'paket' => Student::paketForKelas($kelas),
                'total' => (int) ($counts[$kelas] ?? 0),
                'to_paket' => $paket,
                'to_kelas' => $toKelas,
                'tipe' => $tipe,
            ];
        }

        return $rows;
    }

    /**
     * Jalankan kenaikan kelas untuk daftar siswa. Semua dalam satu transaksi,
     * dikunci per baris dan diperiksa ulang kelayakannya (anti proses ganda).
     *
     * @return array{naik:int, lulus:int, dilewati:int, batch:string}
     */
    public function promote(array $studentIds, string $targetYear, ?int $userId): array
    {
        $batch = (string) Str::uuid();
        $result = ['naik' => 0, 'lulus' => 0, 'dilewati' => 0, 'batch' => $batch];

        DB::transaction(function () use ($studentIds, $targetYear, $userId, $batch, &$result) {
            $students = Student::query()->whereIn('id', $studentIds)->lockForUpdate()->get();
            $eligibleIds = $this->eligibleQuery($targetYear)->whereIn('id', $students->pluck('id'))->pluck('id')->all();
            $result['dilewati'] = count($studentIds) - count($eligibleIds);

            foreach ($students as $student) {
                if (! in_array($student->id, $eligibleIds, true)) {
                    continue;
                }
                [$toPaket, $toKelas, $tipe] = self::destination($student->kelas);

                ClassHistory::create([
                    'student_id' => $student->id,
                    'tipe' => $tipe,
                    'dari_paket' => $student->paket,
                    'dari_kelas' => $student->kelas,
                    'ke_paket' => $toPaket,
                    'ke_kelas' => $toKelas,
                    'tahun_ajaran' => $targetYear,
                    'batch' => $batch,
                    'processed_by' => $userId,
                ]);

                if ($tipe === 'lulus') {
                    $student->status = 'lulus';
                    $student->tahun_lulus = $student->tahun_ajaran ?: $targetYear;
                    $student->last_promotion_year = $targetYear;
                    $result['lulus']++;
                } else {
                    $student->kelas = $toKelas; // paket ikut otomatis (model saving)
                    $student->tahun_ajaran = $targetYear;
                    $student->last_promotion_year = $targetYear;
                    $result['naik']++;
                }
                $student->save();
            }
        });

        return $result;
    }
}