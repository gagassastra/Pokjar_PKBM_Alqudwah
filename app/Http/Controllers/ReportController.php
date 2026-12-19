<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Models\Student;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(private ReportService $service) {}

    public function index(Request $request)
    {
        $report = $this->build($request);
        $years = Student::query()->whereNotNull('tahun_ajaran')->distinct()->orderByDesc('tahun_ajaran')->pluck('tahun_ajaran');

        // Tabel layar dibatasi 500 baris; cetak/PDF/Excel memuat semua.
        return view('reports.index', ['report' => $report, 'years' => $years, 'types' => $this->allowedTypes($request)]);
    }

    public function print(Request $request)
    {
        return view('reports.print', ['report' => $this->build($request), 'logo' => asset(config('pokjar.logo')), 'autoprint' => true, 'pdf' => false]);
    }

    public function pdf(Request $request)
    {
        $report = $this->build($request);
        $pdf = Pdf::loadView('reports.print', ['report' => $report, 'logo' => $this->pdfLogo(), 'autoprint' => false, 'pdf' => true])
            ->setPaper('a4', count($report['columns']) > 8 ? 'landscape' : 'portrait');

        return $pdf->download('laporan-'.$report['type'].'-'.now()->format('Ymd-His').'.pdf');
    }

    public function excel(Request $request)
    {
        $report = $this->build($request);

        return Excel::download(new ReportExport($report), 'laporan-'.$report['type'].'-'.now()->format('Ymd-His').'.xlsx');
    }

    private function build(Request $request): array
    {
        $input = $request->query();
        abort_if(($input['type'] ?? null) === 'pendapatan' && ! $request->user()->isAdmin(), 403, 'Laporan pendapatan hanya untuk administrator.');

        return $this->service->build($input);
    }

    private function allowedTypes(Request $request): array
    {
        $types = ReportService::TYPES;
        if (! $request->user()->isAdmin()) {
            unset($types['pendapatan']);
        }

        return $types;
    }
}