<?php

namespace App\Http\Controllers;

use App\Models\ClassHistory;
use App\Models\Student;
use App\Services\PromotionService;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    public function __construct(private PromotionService $service) {}

    public function index(Request $request)
    {
        $target = $request->query('tahun_ajaran');
        if (! is_string($target) || ! preg_match('/^\d{4}\/\d{4}$/', $target)) {
            $target = PromotionService::nextYear(Student::currentAcademicYear());
        }
        $kelas = in_array((int) $request->query('kelas'), Student::kelasOptions(), true) ? (int) $request->query('kelas') : null;

        $summary = $this->service->summary($target);
        $students = $this->service->eligibleQuery($target)
            ->when($kelas, fn ($q) => $q->where('kelas', $kelas))
            ->orderBy('kelas')->orderBy('nama')
            ->get();

        $recent = ClassHistory::with(['student', 'processor'])->latest('id')->limit(15)->get();

        return view('promotions.index', compact('target', 'kelas', 'summary', 'students', 'recent'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/', function ($attr, $value, $fail) {
                [$a, $b] = array_map('intval', explode('/', $value));
                if ($b !== $a + 1) {
                    $fail('Tahun ajaran harus berurutan, contoh 2026/2027.');
                }
            }],
            'students' => ['required', 'array', 'min:1', 'max:5000'],
            'students.*' => ['integer', 'exists:students,id'],
        ], [
            'students.required' => 'Pilih minimal satu siswa yang akan diproses.',
        ]);

        $res = $this->service->promote($data['students'], $data['tahun_ajaran'], $request->user()->id);

        $msg = "Kenaikan kelas selesai: {$res['naik']} siswa naik kelas, {$res['lulus']} siswa lulus";
        if ($res['dilewati']) {
            $msg .= ", {$res['dilewati']} siswa dilewati (sudah diproses / tidak aktif)";
        }

        return redirect()->route('promotions.index', ['tahun_ajaran' => $data['tahun_ajaran']])->with('success', $msg.'.');
    }
}