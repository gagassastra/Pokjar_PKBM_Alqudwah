<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentRequest;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Services\DocumentService;
use Illuminate\Http\Request;

class StudentDocumentController extends Controller
{
    public function __construct(private DocumentService $docs) {}

    public function store(DocumentRequest $request, Student $student)
    {
        $existed = $student->documents()->where('type', $request->input('type'))->exists();

        try {
            $doc = $this->docs->store($student, $request->input('type'), $request->file('file'), $request->user()->id);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Dokumen gagal diunggah. Terjadi kesalahan saat menyimpan file.');
        }

        return redirect()->route('students.show', [$student, 'tab' => 'dokumen'])
            ->with('success', $doc->label.($existed ? ' berhasil diganti.' : ' berhasil diunggah.'));
    }

    public function view(StudentDocument $document)
    {
        abort_unless($this->docs->exists($document), 404, 'File dokumen tidak ditemukan.');

        $csp = str_starts_with($document->mime, 'image/')
            ? "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox"
            : "default-src 'none'; object-src 'self'; style-src 'unsafe-inline'";

        return response()->file($this->docs->path($document), [
            'Content-Type' => $document->mime,
            'Content-Disposition' => 'inline; filename="'.$this->docs->downloadName($document).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => $csp,
        ]);
    }

    public function download(StudentDocument $document)
    {
        abort_unless($this->docs->exists($document), 404, 'File dokumen tidak ditemukan.');

        return $this->docs->download($document);
    }

    public function destroy(StudentDocument $document)
    {
        $student = $document->student;
        $label = $document->label;
        $this->docs->delete($document);

        return redirect()->route('students.show', [$student, 'tab' => 'dokumen'])->with('success', $label.' berhasil dihapus.');
    }
}