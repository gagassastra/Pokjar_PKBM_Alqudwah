<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    public const TYPES = [
        'semua' => 'Laporan Seluruh Siswa',
        'paket-b' => 'Laporan Siswa Paket B',
        'paket-c' => 'Laporan Siswa Paket C',
        'kelas' => 'Laporan Siswa Berdasarkan Kelas',
        'aktif' => 'Laporan Siswa Aktif',
        'lulus' => 'Laporan Siswa Lulus',
        'dokumen' => 'Laporan Kelengkapan Dokumen',
        'pendapatan' => 'Laporan Pendapatan',
    ];

    public function __construct(private StatsService $stats) {}

    public static function normalize(array $in): array
    {
        $type = array_key_exists($in['type'] ?? '', self::TYPES) ? $in['type'] : 'semua';

        return [
            'type' => $type,
            'paket' => in_array($in['paket'] ?? null, ['B', 'C'], true) ? $in['paket'] : null,
            'kelas' => in_array((int) ($in['kelas'] ?? 0), Student::kelasOptions(), true) ? (int) $in['kelas'] : null,
            'status' => array_key_exists($in['status'] ?? '', Student::STATUSES) ? $in['status'] : null,
            'tahun_ajaran' => preg_match('/^\d{4}\/\d{4}$/', $in['tahun_ajaran'] ?? '') ? $in['tahun_ajaran'] : null,
            'doc' => in_array($in['doc'] ?? null, ['lengkap', 'kurang', 'belum_lengkap', 'belum_tersedia'], true) ? $in['doc'] : null,
            'q' => trim((string) ($in['q'] ?? '')) ?: null,
        ];
    }

    public function query(array $f): Builder
    {
        $q = Student::query()->withDocCount()->with('documents');

        // Tipe laporan menetapkan filter dasar.
        match ($f['type']) {
            'paket-b' => $f['paket'] = 'B',
            'paket-c' => $f['paket'] = 'C',
            'aktif', 'pendapatan' => $f['status'] = 'aktif',
            'lulus' => $f['status'] = 'lulus',
            default => null,
        };

        $q->when($f['paket'], fn ($x, $v) => $x->where('paket', $v))
            ->when($f['kelas'], fn ($x, $v) => $x->where('kelas', $v))
            ->when($f['status'], fn ($x, $v) => $x->where('status', $v))
            ->when($f['tahun_ajaran'], fn ($x, $v) => $x->where('tahun_ajaran', $v))
            ->when($f['doc'], fn ($x, $v) => $x->docStatus($v))
            ->search($f['q']);

        return $f['type'] === 'kelas' ? $q->orderBy('kelas')->orderBy('nama') : $q->orderBy('nama');
    }

    /** Susun data laporan siap tampil / cetak / export. */
    public function build(array $input): array
    {
        $f = self::normalize($input);
        $students = $this->query($f)->get();
        $type = $f['type'];

        $columns = ['No', 'NIS', 'NISN', 'Nama Lengkap', 'L/P', 'Paket', 'Kelas', 'Tahun Ajaran', 'Status'];
        $rows = [];
        $summary = [];

        $i = 0;
        if ($type === 'dokumen') {
            $docTypes = config('pokjar.documents');
            $columns = ['No', 'Nama Lengkap', 'Paket', 'Kelas', 'Status'];
            foreach ($docTypes as $d) {
                $columns[] = $d['label'].($d['required'] ? '' : ' (opsional)');
            }
            array_push($columns, 'Kelengkapan', 'Keterangan');
            foreach ($students as $s) {
                $have = $s->documents->pluck('type')->all();
                $row = [++$i, $s->nama, $s->paket_label, $s->kelas, $s->status_label];
                foreach (array_keys($docTypes) as $t) {
                    $row[] = in_array($t, $have, true) ? 'Ada' : 'Belum';
                }
                $row[] = $s->doc_percent.'%';
                $row[] = $s->doc_status_label;
                $rows[] = $row;
            }
            $summary = [
                'Lengkap' => $students->where('doc_status', 'lengkap')->count(),
                'Belum lengkap' => $students->where('doc_status', 'belum_lengkap')->count(),
                'Belum tersedia' => $students->where('doc_status', 'belum_tersedia')->count(),
            ];
        } elseif ($type === 'pendapatan') {
            $columns = ['No', 'NIS', 'Nama Lengkap', 'Paket', 'Kelas', 'Tahun Ajaran', 'Status', 'Biaya (Rp)'];
            foreach ($students as $s) {
                $rows[] = [++$i, $s->nis ?: '-', $s->nama, $s->paket_label, $s->kelas, $s->tahun_ajaran ?: '-', $s->status_label, $s->fee];
            }
            $feeB = (int) config('pokjar.fees.B');
            $feeC = (int) config('pokjar.fees.C');
            $cb = $students->where('paket', 'B')->where('status', 'aktif')->count();
            $cc = $students->where('paket', 'C')->where('status', 'aktif')->count();
            $rev = [
                'aktif_b' => $cb, 'aktif_c' => $cc, 'fee_b' => $feeB, 'fee_c' => $feeC,
                'pendapatan_b' => $cb * $feeB, 'pendapatan_c' => $cc * $feeC, 'total' => $cb * $feeB + $cc * $feeC,
            ];
            $summary = [
                'Siswa aktif Paket B' => $rev['aktif_b'].' x Rp'.number_format($rev['fee_b'], 0, ',', '.').' = Rp'.number_format($rev['pendapatan_b'], 0, ',', '.'),
                'Siswa aktif Paket C' => $rev['aktif_c'].' x Rp'.number_format($rev['fee_c'], 0, ',', '.').' = Rp'.number_format($rev['pendapatan_c'], 0, ',', '.'),
                'Total pendapatan' => 'Rp'.number_format($rev['total'], 0, ',', '.'),
            ];
        } else {
            $columns = ['No', 'NIS', 'NISN', 'Nama Lengkap', 'L/P', 'Tempat, Tgl Lahir', 'Paket', 'Kelas', 'Tahun Ajaran', 'Status', 'Dokumen'];
            foreach ($students as $s) {
                $ttl = trim(($s->tempat_lahir ?: '').($s->tanggal_lahir ? ', '.$s->tanggal_lahir->translatedFormat('d-m-Y') : ''), ', ');
                $rows[] = [++$i, $s->nis ?: '-', $s->nisn ?: '-', $s->nama, $s->jenis_kelamin, $ttl ?: '-', $s->paket_label, $s->kelas, $s->tahun_ajaran ?: '-', $s->status_label, $s->doc_percent.'%'];
            }
            $summary = [
                'Paket B' => $students->where('paket', 'B')->count(),
                'Paket C' => $students->where('paket', 'C')->count(),
                'Aktif' => $students->where('status', 'aktif')->count(),
                'Lulus' => $students->where('status', 'lulus')->count(),
            ];
        }

        // Keterangan filter yang diterapkan
        $desc = [];
        $effectivePaket = match ($type) {'paket-b' => 'B', 'paket-c' => 'C', default => $f['paket']};
        $effectiveStatus = match ($type) {'aktif', 'pendapatan' => 'aktif', 'lulus' => 'lulus', default => $f['status']};
        if ($effectivePaket) {
            $desc[] = 'Paket '.$effectivePaket;
        }
        if ($f['kelas']) {
            $desc[] = 'Kelas '.$f['kelas'];
        }
        if ($effectiveStatus) {
            $desc[] = 'Status '.Student::STATUSES[$effectiveStatus];
        }
        if ($f['tahun_ajaran']) {
            $desc[] = 'Tahun ajaran '.$f['tahun_ajaran'];
        }
        if ($f['doc']) {
            $desc[] = 'Dokumen '.str_replace('_', ' ', $f['doc']);
        }
        if ($f['q']) {
            $desc[] = 'Pencarian "'.$f['q'].'"';
        }

        return [
            'type' => $type,
            'title' => self::TYPES[$type],
            'filters' => $f,
            'filter_desc' => $desc ? implode(' | ', $desc) : 'Semua data',
            'columns' => $columns,
            'rows' => $rows,
            'summary' => $summary,
            'count' => count($rows),
        ];
    }
}