<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassHistory extends Model
{
    protected $fillable = [
        'student_id', 'tipe', 'dari_paket', 'dari_kelas', 'ke_paket', 'ke_kelas',
        'tahun_ajaran', 'batch', 'processed_by',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}