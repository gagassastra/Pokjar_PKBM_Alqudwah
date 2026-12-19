<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;

class StudentMarkController extends Controller
{
    public function toggle(Request $request, Student $student)
    {
        $mark = $student->mark;
        if ($mark) {
            $mark->delete();
            $msg = 'Tanda pada siswa "'.$student->nama.'" dibatalkan.';
        } else {
            $student->mark()->create(['marked_by' => $request->user()->id]);
            $msg = 'Siswa "'.$student->nama.'" berhasil ditandai.';
        }

        return back()->with('success', $msg);
    }
}