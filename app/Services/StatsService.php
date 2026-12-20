<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;

class StatsService
{
    /** Pendapatan = jumlah siswa AKTIF berusia di bawah batas maksimal per paket x biaya paket. */
    public function revenue(?Builder $query = null): array
    {
        $query ??= Student::query();
        $counts = (clone $query)->revenueEligible()->selectRaw('paket, count(*) as total')->groupBy('paket')->pluck('total', 'paket');

        return $this->summarizeRevenue((int) ($counts['B'] ?? 0), (int) ($counts['C'] ?? 0));
    }

    public function summarizeRevenue(int $countB, int $countC): array
    {
        $feeB = (int) config('pokjar.fees.B');
        $feeC = (int) config('pokjar.fees.C');

        return [
            'aktif_b' => $countB,
            'aktif_c' => $countC,
            'fee_b' => $feeB,
            'fee_c' => $feeC,
            'pendapatan_b' => $countB * $feeB,
            'pendapatan_c' => $countC * $feeC,
            'total' => $countB * $feeB + $countC * $feeC,
        ];
    }

    public function dashboard(): array
    {
        $byStatus = Student::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $byPaket = Student::query()->selectRaw('paket, count(*) as total')->groupBy('paket')->pluck('total', 'paket');
        $byKelas = Student::query()->selectRaw('kelas, count(*) as total')->groupBy('kelas')->pluck('total', 'kelas');
        $byKelasAktif = Student::active()->selectRaw('kelas, count(*) as total')->groupBy('kelas')->pluck('total', 'kelas');
        $byKelasPendapatan = Student::revenueEligible()->selectRaw('kelas, count(*) as total')->groupBy('kelas')->pluck('total', 'kelas');
        $byYear = Student::query()->whereNotNull('tahun_ajaran')->selectRaw('tahun_ajaran, count(*) as total')->groupBy('tahun_ajaran')->orderBy('tahun_ajaran')->pluck('total', 'tahun_ajaran');

        $kelasRows = [];
        foreach (Student::kelasOptions() as $k) {
            $paket = Student::paketForKelas($k);
            $eligible = (int) ($byKelasPendapatan[$k] ?? 0);
            $kelasRows[] = [
                'kelas' => $k,
                'paket' => $paket,
                'total' => (int) ($byKelas[$k] ?? 0),
                'aktif' => (int) ($byKelasAktif[$k] ?? 0),
                'pendapatan_count' => $eligible,
                'pendapatan' => $eligible * (int) config('pokjar.fees.'.$paket),
            ];
        }

        $incompleteQuery = Student::incompleteDocs();

        return [
            'total' => (int) $byStatus->sum(),
            'paket_b' => (int) ($byPaket['B'] ?? 0),
            'paket_c' => (int) ($byPaket['C'] ?? 0),
            'aktif' => (int) ($byStatus['aktif'] ?? 0),
            'nonaktif' => (int) ($byStatus['nonaktif'] ?? 0),
            'lulus' => (int) ($byStatus['lulus'] ?? 0),
            'doc_incomplete' => (clone $incompleteQuery)->count(),
            'revenue' => $this->revenue(),
            'kelas_rows' => $kelasRows,
            'by_year' => $byYear,
            'latest' => Student::withDocCount()->with('mark')->latest('id')->limit(6)->get(),
            'incomplete_list' => (clone $incompleteQuery)->withDocCount()->orderBy('nama')->limit(6)->get(),
            'marked_count' => Student::whereHas('mark')->count(),
            'marked_list' => Student::withDocCount()->whereHas('mark')->orderBy('nama')->limit(6)->get(),
        ];
    }
}