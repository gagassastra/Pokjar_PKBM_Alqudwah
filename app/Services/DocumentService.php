<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentService
{
    private function disk()
    {
        return Storage::disk(config('pokjar.upload.disk'));
    }

    /**
     * Simpan (atau ganti) satu dokumen siswa. File lama baru dihapus setelah file baru berhasil tersimpan.
     */
    public function store(Student $student, string $type, UploadedFile $file, ?int $userId): StudentDocument
    {
        // Ekstensi ditentukan dari isi file (bukan dari nama yang dikirim klien).
        $ext = $file->guessExtension() ?: 'bin';
        $name = $type.'_'.Str::lower(Str::random(32)).'.'.$ext;
        $dir = 'students/'.$student->id;

        $path = $this->disk()->putFileAs($dir, $file, $name);
        if (! $path) {
            throw new \RuntimeException('Gagal menyimpan file.');
        }

        $existing = $student->documents()->where('type', $type)->first();
        $oldPath = $existing?->path;

        try {
            $doc = $student->documents()->updateOrCreate(
                ['type' => $type],
                [
                    'original_name' => Str::limit(preg_replace('/[^\pL\pN\s\.\-_\(\)]/u', '', $file->getClientOriginalName()) ?: 'dokumen.'.$ext, 200, ''),
                    'path' => $path,
                    'mime' => $file->getMimeType() ?: 'application/octet-stream',
                    'size' => $file->getSize(),
                    'uploaded_by' => $userId,
                ]
            );
        } catch (\Throwable $e) {
            $this->disk()->delete($path); // rollback file baru
            throw $e;
        }

        if ($oldPath && $oldPath !== $path) {
            $this->disk()->delete($oldPath);
        }

        return $doc;
    }

    /**
     * Simpan beberapa dokumen sekaligus (opsional per jenis). Mengembalikan [jumlah_berhasil, daftar_label_gagal].
     *
     * @param  array<string, UploadedFile|null>  $files
     * @return array{0:int, 1:array<int,string>}
     */
    public function storeMany(Student $student, array $files, ?int $userId = null): array
    {
        $uploaded = 0;
        $failed = [];

        foreach (config('pokjar.documents') as $type => $cfg) {
            $file = $files[$type] ?? null;
            if (! $file instanceof UploadedFile) {
                continue;
            }
            try {
                $this->store($student, $type, $file, $userId);
                $uploaded++;
            } catch (\Throwable $e) {
                report($e);
                $failed[] = $cfg['label'];
            }
        }

        return [$uploaded, $failed];
    }

    public function delete(StudentDocument $doc): void
    {
        $path = $doc->path;
        $doc->delete();
        $this->disk()->delete($path);
    }

    public function exists(StudentDocument $doc): bool
    {
        return $this->disk()->exists($doc->path);
    }

    public function path(StudentDocument $doc): string
    {
        return $this->disk()->path($doc->path);
    }

    public function download(StudentDocument $doc)
    {
        return $this->disk()->download($doc->path, $this->downloadName($doc));
    }

    public function downloadName(StudentDocument $doc): string
    {
        $ext = pathinfo($doc->path, PATHINFO_EXTENSION);

        return Str::slug($doc->student->nama.' '.$doc->label).'.'.$ext;
    }
}