<?php

namespace App\Support;

use App\Models\Student;

class StudentSpreadsheetSchema
{
    /**
     * Definisi kolom standar untuk template, export, dan import data siswa.
     *
     * @return array<string, array{heading: string, required: bool, text: bool, export_only?: bool, guide: string, example: string}>
     */
    public static function columns(): array
    {
        return [
            'nis' => [
                'heading' => 'NIS',
                'required' => false,
                'text' => true,
                'guide' => 'Nomor induk siswa (maks. 30 karakter, unik jika diisi). Format kolom teks agar angka 0 di depan tidak hilang.',
                'example' => '2025001',
            ],
            'nisn' => [
                'heading' => 'NISN',
                'required' => false,
                'text' => true,
                'guide' => 'Harus tepat 10 digit angka (unik jika diisi). Format kolom teks.',
                'example' => '0012345678',
            ],
            'nik' => [
                'heading' => 'NIK',
                'required' => false,
                'text' => true,
                'guide' => 'Harus tepat 16 digit angka (unik jika diisi). Format kolom teks.',
                'example' => '3201234567890001',
            ],
            'nama' => [
                'heading' => 'Nama Lengkap',
                'required' => true,
                'text' => true,
                'guide' => 'Nama lengkap siswa (maks. 150 karakter).',
                'example' => 'Siti Aminah',
            ],
            'jenis_kelamin' => [
                'heading' => 'Jenis Kelamin',
                'required' => true,
                'text' => true,
                'guide' => 'Isi L (Laki-laki) atau P (Perempuan).',
                'example' => 'P',
            ],
            'tempat_lahir' => [
                'heading' => 'Tempat Lahir',
                'required' => true,
                'text' => true,
                'guide' => 'Kota/kabupaten tempat lahir (maks. 100 karakter).',
                'example' => 'Bogor',
            ],
            'tanggal_lahir' => [
                'heading' => 'Tanggal Lahir',
                'required' => true,
                'text' => true,
                'guide' => 'Format YYYY-MM-DD (mis. 2010-05-10) atau DD/MM/YYYY (mis. 10/05/2010). Tidak boleh melebihi hari ini.',
                'example' => '2010-05-10',
            ],
            'telepon' => [
                'heading' => 'Telepon',
                'required' => false,
                'text' => true,
                'guide' => 'Nomor telepon/WhatsApp (6–25 karakter angka, +, -, spasi, atau kurung). Format kolom teks.',
                'example' => '081234567890',
            ],
            'alamat' => [
                'heading' => 'Alamat',
                'required' => false,
                'text' => true,
                'guide' => 'Alamat domisili siswa (maks. 500 karakter).',
                'example' => 'Jl. Merdeka No. 10, Bogor',
            ],
            'nama_ayah' => [
                'heading' => 'Nama Ayah',
                'required' => true,
                'text' => true,
                'guide' => 'Nama ayah kandung/angkat (maks. 150 karakter).',
                'example' => 'Ahmad',
            ],
            'nama_ibu' => [
                'heading' => 'Nama Ibu',
                'required' => true,
                'text' => true,
                'guide' => 'Nama ibu kandung/angkat (maks. 150 karakter).',
                'example' => 'Aminah',
            ],
            'nama_wali' => [
                'heading' => 'Nama Wali',
                'required' => false,
                'text' => true,
                'guide' => 'Nama wali jika ada (maks. 150 karakter).',
                'example' => '',
            ],
            'asal_sekolah' => [
                'heading' => 'Asal Sekolah',
                'required' => false,
                'text' => true,
                'guide' => 'Nama sekolah asal sebelumnya (maks. 150 karakter).',
                'example' => 'SDN 01 Bogor',
            ],
            'paket' => [
                'heading' => 'Paket',
                'required' => false,
                'text' => true,
                'export_only' => true,
                'guide' => 'Otomatis ditentukan oleh Kelas (7–9 = Paket B, 10–12 = Paket C). Diabaikan saat import.',
                'example' => 'B',
            ],
            'kelas' => [
                'heading' => 'Kelas',
                'required' => true,
                'text' => false,
                'guide' => 'Angka kelas: 7, 8, 9 (Paket B) atau 10, 11, 12 (Paket C). Paket otomatis mengikuti kelas.',
                'example' => '8',
            ],
            'tahun_ajaran' => [
                'heading' => 'Tahun Ajaran',
                'required' => true,
                'text' => true,
                'guide' => 'Format YYYY/YYYY berurutan, contoh '.Student::currentAcademicYear().'.',
                'example' => Student::currentAcademicYear(),
            ],
            'status' => [
                'heading' => 'Status',
                'required' => false,
                'text' => true,
                'guide' => 'Isi aktif, nonaktif, atau lulus. Jika dikosongkan otomatis menjadi aktif.',
                'example' => 'aktif',
            ],
            'tahun_lulus' => [
                'heading' => 'Tahun Lulus',
                'required' => false,
                'text' => true,
                'guide' => 'Opsional (hanya untuk status lulus). Format YYYY/YYYY. Jika status lulus dan kosong, otomatis mengikuti Tahun Ajaran.',
                'example' => '',
            ],
            'catatan' => [
                'heading' => 'Catatan',
                'required' => false,
                'text' => true,
                'guide' => 'Catatan administrasi tambahan (maks. 1000 karakter).',
                'example' => '',
            ],
        ];
    }

    /** @return array<int, string> */
    public static function exportHeadings(): array
    {
        return array_values(array_map(fn (array $col) => $col['heading'], self::columns()));
    }

    /** @return array<string, array{heading: string, required: bool, text: bool, export_only?: bool, guide: string, example: string}> */
    public static function templateColumns(): array
    {
        return array_filter(self::columns(), fn (array $col) => ! ($col['export_only'] ?? false));
    }

    /** @return array<int, string> */
    public static function templateHeadings(): array
    {
        return array_values(array_map(fn (array $col) => $col['heading'], self::templateColumns()));
    }

    /**
     * Peta alias heading slug (dari WithHeadingRow) ke field database siswa.
     *
     * @return array<string, string>
     */
    public static function headingAliases(): array
    {
        return [
            'nis' => 'nis',
            'nomor_induk' => 'nis',
            'nisn' => 'nisn',
            'nik' => 'nik',
            'nama' => 'nama',
            'nama_lengkap' => 'nama',
            'jenis_kelamin' => 'jenis_kelamin',
            'jk' => 'jenis_kelamin',
            'l_p' => 'jenis_kelamin',
            'tempat_lahir' => 'tempat_lahir',
            'tanggal_lahir' => 'tanggal_lahir',
            'tgl_lahir' => 'tanggal_lahir',
            'telepon' => 'telepon',
            'nomor_telepon' => 'telepon',
            'no_telepon' => 'telepon',
            'no_telp' => 'telepon',
            'no_hp' => 'telepon',
            'whatsapp' => 'telepon',
            'alamat' => 'alamat',
            'nama_ayah' => 'nama_ayah',
            'ayah' => 'nama_ayah',
            'nama_ibu' => 'nama_ibu',
            'ibu' => 'nama_ibu',
            'nama_wali' => 'nama_wali',
            'wali' => 'nama_wali',
            'asal_sekolah' => 'asal_sekolah',
            'paket' => 'paket',
            'kelas' => 'kelas',
            'tahun_ajaran' => 'tahun_ajaran',
            'status' => 'status',
            'tahun_lulus' => 'tahun_lulus',
            'catatan' => 'catatan',
        ];
    }

    /** @return array<int, string> */
    public static function requiredImportFields(): array
    {
        return array_keys(array_filter(self::columns(), fn (array $col) => $col['required']));
    }
}
