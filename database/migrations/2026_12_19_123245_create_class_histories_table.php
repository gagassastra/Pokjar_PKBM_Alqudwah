<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->enum('tipe', ['naik', 'lulus']);
            $table->enum('dari_paket', ['B', 'C']);
            $table->unsignedTinyInteger('dari_kelas');
            $table->enum('ke_paket', ['B', 'C']);
            $table->unsignedTinyInteger('ke_kelas');
            $table->string('tahun_ajaran', 9)->nullable()->index(); // tahun ajaran tujuan
            $table->string('batch', 36)->index();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_histories');
    }
};