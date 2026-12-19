<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentRequest;
use App\Models\Student;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StudentController extends Controller
{
    private const SORTS = ['nama', 'nis', 'kelas', 'paket', 'status', 'tahun_ajaran', 'created_at'];

    public function __construct(private DocumentService $docs) {}

    public function index(Request $request)
    {
        $sort = in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'nama';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $perPage = in_array((int) $request->query('per_page'), [10, 25, 50, 100], true) ? (int) $request->query('per_page') : 15;

        $students = Student::query()
            ->withDocCount()
            ->with('mark')
            ->search($request->query('q'))
            ->when(in_array($request->query('paket'), ['B', 'C'], true), fn ($q) => $q->where('paket', $request->query('paket')))
            ->when(in_array((int) $request->query('kelas'), Student::kelasOptions(), true), fn ($q) => $q->where('kelas', (int) $request->query('kelas')))
            ->when(array_key_exists((string) $request->query('status'), Student::STATUSES), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->query('tahun_ajaran'), fn ($q, $v) => $q->where('tahun_ajaran', $v))
            ->when($request->boolean('marked'), fn ($q) => $q->whereHas('mark'))
            ->docStatus($request->query('doc'))
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        $years = Student::query()->whereNotNull('tahun_ajaran')->distinct()->orderByDesc('tahun_ajaran')->pluck('tahun_ajaran');

        return view('students.index', compact('students', 'sort', 'dir', 'years'));
    }

    public function create()
    {
        return view('students.form', [
            'student' => new Student(['status' => 'aktif', 'jenis_kelamin' => 'L', 'tahun_ajaran' => Student::currentAcademicYear()]),
        ]);
    }

    public function store(StudentRequest $request)
    {
        $student = Student::create($this->payload($request));
        [$uploaded, $failed] = $this->docs->storeMany($student, $request->file('documents', []), $request->user()?->id);

        $msg = 'Data siswa berhasil disimpan'.($uploaded ? " beserta {$uploaded} berkas dokumen." : '.');
        $redirect = redirect()->route('students.show', $student)->with('success', $msg);

        return $failed ? $redirect->with('warning', 'Sebagian berkas gagal diunggah: '.implode(', ', $failed).'.') : $redirect;
    }

    public function show(Student $student)
    {
        $student->load(['documents.uploader', 'mark.user', 'histories.processor']);

        return view('students.show', compact('student'));
    }

    public function edit(Student $student)
    {
        $student->load('documents');

        return view('students.form', compact('student'));
    }

    public function update(StudentRequest $request, Student $student)
    {
        $student->update($this->payload($request, $student));
        [$uploaded, $failed] = $this->docs->storeMany($student, $request->file('documents', []), $request->user()?->id);

        $msg = 'Data siswa berhasil diperbarui'.($uploaded ? " dan {$uploaded} berkas dokumen disimpan." : '.');
        $redirect = redirect()->route('students.show', $student)->with('success', $msg);

        return $failed ? $redirect->with('warning', 'Sebagian berkas gagal diunggah: '.implode(', ', $failed).'.') : $redirect;
    }

    public function destroy(Student $student)
    {
        // Soft delete: data & dokumen tetap aman di server dan dapat dipulihkan oleh admin database.
        $student->delete();

        return redirect()->route('students.index')->with('success', 'Data siswa "'.$student->nama.'" berhasil dihapus.');
    }

    public function print(Student $student)
    {
        $student->load(['documents', 'histories']);

        return view('students.print', [
            'student' => $student,
            'logo' => asset(config('pokjar.logo')),
            'pdf' => false,
        ]);
    }

    public function pdf(Student $student)
    {
        $student->load(['documents', 'histories']);
        $pdf = Pdf::loadView('students.print', [
            'student' => $student,
            'logo' => $this->pdfLogo(),
            'pdf' => true,
        ])->setPaper('a4', 'portrait');

        return $pdf->download('data-siswa-'.Str::slug($student->nama).'.pdf');
    }

    private function payload(StudentRequest $request, ?Student $student = null): array
    {
        $data = $request->validated();
        unset($data['paket'], $data['documents']); // paket ditentukan oleh kelas; dokumen ditangani oleh DocumentService

        if ($data['status'] === 'lulus') {
            $data['tahun_lulus'] = $student?->tahun_lulus ?: $data['tahun_ajaran'];
        } else {
            $data['tahun_lulus'] = null;
        }

        return $data;
    }
}