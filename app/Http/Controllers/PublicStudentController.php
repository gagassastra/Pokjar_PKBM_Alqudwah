<?php

namespace App\Http\Controllers;

use App\Http\Requests\PublicStudentRequest;
use App\Models\Student;
use App\Services\DocumentService;

class PublicStudentController extends Controller
{
    public function __construct(private DocumentService $docs) {}

    public function create()
    {
        return view('public.student-form', [
            'student' => new Student([
                'jenis_kelamin' => 'L',
                'tahun_ajaran' => Student::currentAcademicYear(),
            ]),
        ]);
    }

    public function store(PublicStudentRequest $request)
    {
        $data = $request->validated();
        unset($data['paket'], $data['documents'], $data['status']);

        // Pendaftar mandiri selalu masuk sebagai siswa aktif sesuai kelas pilihannya.
        $data['status'] = 'aktif';
        $data['tahun_lulus'] = null;

        $student = Student::create($data);
        [$uploaded, $failed] = $this->docs->storeMany($student, $request->file('documents', []), null);

        $redirect = redirect()->route('home')
            ->with('success', 'Data Anda berhasil dikirim dan tersimpan di POKJAR AL-QUDWAH.')
            ->with('registered', [
                'nama' => $student->nama,
                'paket' => $student->paket,
                'kelas' => $student->kelas,
                'tahun_ajaran' => $student->tahun_ajaran,
                'uploaded' => $uploaded,
            ]);

        return $failed ? $redirect->with('warning', 'Sebagian berkas gagal diunggah: '.implode(', ', $failed).'. Anda dapat menyerahkannya menyusul ke pengelola.') : $redirect;
    }
}
