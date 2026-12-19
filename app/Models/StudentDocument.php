<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDocument extends Model
{
    protected $fillable = ['student_id', 'type', 'original_name', 'path', 'mime', 'size', 'uploaded_by'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getLabelAttribute(): string
    {
        return config('pokjar.documents.'.$this->type.'.label', strtoupper($this->type));
    }

    public function getHumanSizeAttribute(): string
    {
        $kb = $this->size / 1024;

        return $kb >= 1024 ? number_format($kb / 1024, 2, ',', '.').' MB' : number_format($kb, 0, ',', '.').' KB';
    }
}