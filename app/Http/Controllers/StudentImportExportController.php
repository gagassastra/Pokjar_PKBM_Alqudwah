<?php

namespace App\Http\Controllers;

use App\Exports\StudentsExport;
use App\Exports\StudentsTemplateExport;
use App\Http\Requests\StudentImportRequest;
use App\Imports\StudentsImport;
use App\Support\StudentSpreadsheetSchema;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class StudentImportExportController extends Controller
{
    public function export(Request $request)
    {
        return Excel::download(
            new StudentsExport($request->query()),
            'data-siswa-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function showImport()
    {
        return view('students.import', [
            'columns' => StudentSpreadsheetSchema::templateColumns(),
            'maxMb' => config('pokjar.upload.max_kb', 5120) / 1024,
        ]);
    }

    public function template()
    {
        return Excel::download(new StudentsTemplateExport, 'template-import-siswa.xlsx');
    }

    public function import(StudentImportRequest $request)
    {
        $mode = $request->input('mode', 'create');
        $import = new StudentsImport($mode);
        Cell::setValueBinder(new DefaultValueBinder);

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors(['file' => 'File tidak dapat dibaca. Pastikan file berformat .xlsx, .xls, atau .csv yang valid dan tidak rusak.'])
                ->with('error', 'File tidak dapat dibaca. Pastikan file berformat .xlsx, .xls, atau .csv yang valid dan tidak rusak.');
        }

        if ($import->hasErrors()) {
            $errors = $import->errors();

            return back()
                ->withInput()
                ->with('import_errors', $errors)
                ->with('error', 'Import dibatalkan karena ditemukan '.count($errors).' kesalahan pada data. Perbaiki file lalu unggah kembali.');
        }

        $created = $import->createdCount();
        $updated = $import->updatedCount();
        $parts = [];
        if ($created > 0) {
            $parts[] = "{$created} siswa ditambahkan";
        }
        if ($updated > 0) {
            $parts[] = "{$updated} siswa diperbarui";
        }
        $summary = $parts ? implode(', ', $parts) : '0 siswa diproses';

        return redirect()->route('students.index')->with('success', "Import data siswa selesai: {$summary}.");
    }
}
