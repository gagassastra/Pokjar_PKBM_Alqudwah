<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();

            // A. Identitas siswa
            $table->string('nis', 30)->nullable()->index();      // nomor induk / identitas siswa
            $table->string('nisn', 20)->nullable()->index();
            $table->string('nik', 20)->nullable()->index();
            $table->string('nama', 150)->index();
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->text('alamat')->nullable();
            $table->string('telepon', 25)->nullable();
            $table->string('nama_ayah', 150)->nullable();
            $table->string('nama_ibu', 150)->nullable();
            $table->string('nama_wali', 150)->nullable();
            $table->string('asal_sekolah', 150)->nullable();

            // B. Informasi pendidikan
            $table->enum('paket', ['B', 'C'])->index();
            $table->unsignedTinyInteger('kelas')->index();       // 7..12
            $table->string('tahun_ajaran', 9)->nullable()->index(); // 2025/2026
            $table->enum('status', ['aktif', 'nonaktif', 'lulus'])->default('aktif')->index();
            $table->string('tahun_lulus', 9)->nullable();
            $table->string('last_promotion_year', 9)->nullable(); // pencegah kenaikan kelas ganda

            // C. Informasi administrasi
            $table->text('catatan')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};