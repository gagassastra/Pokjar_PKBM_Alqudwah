<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return array_merge([
            'nama' => 'Siti Aminah', 'jenis_kelamin' => 'P', 'kelas' => 8, 'tahun_ajaran' => '2025/2026', 'status' => 'aktif',
            'nisn' => '1234567890', 'nik' => '3201234567890001', 'tempat_lahir' => 'Bogor', 'tanggal_lahir' => '2010-05-10',
            'nama_ayah' => 'Ahmad', 'nama_ibu' => 'Aminah',
        ], $over);
    }

    public function test_create_student_derives_paket_from_kelas_on_backend(): void
    {
        $this->actingAs(User::factory()->create());

        // paket "C" dikirim paksa untuk kelas 8 -> harus diabaikan
        $this->post('/siswa', $this->payload(['paket' => 'C']))->assertSessionHasNoErrors();
        $s = Student::first();
        $this->assertSame('B', $s->paket);
        $this->assertSame(8, $s->kelas);

        $this->post('/siswa', $this->payload(['nama' => 'Ali', 'nisn' => null, 'nik' => null, 'kelas' => 11]));
        $this->assertSame('C', Student::where('nama', 'Ali')->first()->paket);
    }

    public function test_changing_kelas_updates_paket(): void
    {
        $this->actingAs(User::factory()->create());
        $s = Student::factory()->kelas(9)->create();
        $this->put("/siswa/{$s->id}", $this->payload(['nama' => $s->nama, 'kelas' => 10, 'nisn' => null, 'nik' => null]))->assertSessionHasNoErrors();
        $this->assertSame('C', $s->fresh()->paket);
    }

    public function test_validation(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/siswa', [])->assertSessionHasErrors(['nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'nama_ayah', 'nama_ibu', 'kelas', 'tahun_ajaran', 'status']);
        $this->post('/siswa', $this->payload(['tempat_lahir' => '   ', 'tanggal_lahir' => '', 'nama_ayah' => '   ', 'nama_ibu' => '']))->assertSessionHasErrors(['tempat_lahir', 'tanggal_lahir', 'nama_ayah', 'nama_ibu']);
        $this->post('/siswa', $this->payload(['kelas' => 6]))->assertSessionHasErrors('kelas');
        $this->post('/siswa', $this->payload(['nisn' => '123']))->assertSessionHasErrors('nisn');
        $this->post('/siswa', $this->payload(['tahun_ajaran' => '2025/2030']))->assertSessionHasErrors('tahun_ajaran');

        $this->post('/siswa', $this->payload());
        $this->post('/siswa', $this->payload(['nama' => 'Lain']))->assertSessionHasErrors(['nisn', 'nik']);

        $existing = Student::firstOrFail();
        $this->put("/siswa/{$existing->id}", $this->payload(['tempat_lahir' => '', 'tanggal_lahir' => null, 'nama_ayah' => '', 'nama_ibu' => null]))
            ->assertSessionHasErrors(['tempat_lahir', 'tanggal_lahir', 'nama_ayah', 'nama_ibu']);
    }

    public function test_edit_and_view_detail(): void
    {
        $this->actingAs(User::factory()->create());
        $s = Student::factory()->create(['nama' => 'Budi Santoso']);
        $this->get("/siswa/{$s->id}")->assertOk()->assertSee('Budi Santoso');
        $this->get("/siswa/{$s->id}/edit")->assertOk();
        $this->get("/siswa/{$s->id}/cetak")->assertOk()->assertSee('logo_PKBM-removebg-preview.png');
        $this->get("/siswa/{$s->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->put("/siswa/{$s->id}", $this->payload(['nama' => 'Budi Baru', 'nisn' => null, 'nik' => null, 'kelas' => $s->kelas]))
            ->assertRedirect("/siswa/{$s->id}");
        $this->assertSame('Budi Baru', $s->fresh()->nama);
    }

    public function test_admin_delete_soft_deletes(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $s = Student::factory()->create();
        $this->delete("/siswa/{$s->id}")->assertRedirect('/siswa');
        $this->assertSoftDeleted($s);
        $this->get("/siswa/{$s->id}")->assertNotFound();
    }

    public function test_search_filter_sort_and_pagination(): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->kelas(7)->create(['nama' => 'Andi Pratama']);
        Student::factory()->kelas(10)->create(['nama' => 'Budi Hartono']);
        Student::factory()->kelas(12)->status('lulus')->create(['nama' => 'Citra Dewi']);
        Student::factory()->count(20)->kelas(8)->create();

        $this->get('/siswa?q=Andi')->assertSee('Andi Pratama')->assertDontSee('Budi Hartono');
        $this->get('/siswa?paket=C&per_page=100')->assertSee('Budi Hartono')->assertSee('Citra Dewi')->assertDontSee('Andi Pratama');
        $this->get('/siswa?kelas=10')->assertSee('Budi Hartono')->assertDontSee('Citra Dewi');
        $this->get('/siswa?status=lulus')->assertSee('Citra Dewi')->assertDontSee('Budi Hartono');
        $this->get('/siswa?sort=nama&dir=desc&per_page=10')->assertOk();
        $page1 = $this->get('/siswa?per_page=10');
        $page1->assertSee('Berikutnya');
        $this->get('/siswa?per_page=10&page=2')->assertOk()->assertSee('Sebelumnya');
    }

    public function test_search_treats_input_as_literal(): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->create(['nama' => 'Normal']);
        $this->get("/siswa?q=%27%20OR%201%3D1%20--")->assertOk()->assertDontSee('Normal');
        $this->get('/siswa?q=%25')->assertOk()->assertDontSee('Normal');
    }

    public function test_names_are_escaped(): void
    {
        $this->actingAs(User::factory()->create());
        Student::factory()->create(['nama' => '<script>alert(1)</script>']);
        $this->get('/siswa')->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_optional_documents_upload_on_student_create_and_edit(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());

        // 1. Tambah siswa tanpa berkas apa pun tetap berhasil
        $this->post('/siswa', $this->payload(['nama' => 'Tanpa Berkas']))->assertSessionHasNoErrors();
        $tanpa = Student::where('nama', 'Tanpa Berkas')->firstOrFail();
        $this->assertSame(0, $tanpa->documents()->count());

        // 2. Tambah siswa dengan sebagian berkas (Ijazah PDF + KTP JPG), KK/Akta/KIP/PKH kosong
        $ijazahPdf = UploadedFile::fake()->create('ijazah.pdf', 120, 'application/pdf');
        $ktpJpg = UploadedFile::fake()->image('ktp.jpg', 200, 200);

        $this->post('/siswa', $this->payload([
            'nama' => 'Sebagian Berkas',
            'nisn' => '1234567891',
            'nik' => '3201234567890002',
            'documents' => [
                'ijazah' => $ijazahPdf,
                'ktp' => $ktpJpg,
            ],
        ]))->assertSessionHasNoErrors();

        $sebagian = Student::where('nama', 'Sebagian Berkas')->firstOrFail();
        $this->assertSame(2, $sebagian->documents()->count());
        $ijazahDoc = $sebagian->documents()->where('type', 'ijazah')->firstOrFail();
        $ktpDoc = $sebagian->documents()->where('type', 'ktp')->firstOrFail();
        Storage::disk('local')->assertExists($ijazahDoc->path);
        Storage::disk('local')->assertExists($ktpDoc->path);

        // 3. Edit siswa: tambah PKH (PDF) dan ganti KTP (JPG), Ijazah lama tidak terhapus
        $oldKtpPath = $ktpDoc->path;
        $newKtpJpg = UploadedFile::fake()->image('ktp-baru.jpg', 250, 250);
        $pkhPdf = UploadedFile::fake()->create('pkh.pdf', 80, 'application/pdf');

        $this->put("/siswa/{$sebagian->id}", $this->payload([
            'nama' => 'Sebagian Berkas Edit',
            'nisn' => '1234567891',
            'nik' => '3201234567890002',
            'documents' => [
                'ktp' => $newKtpJpg,
                'pkh' => $pkhPdf,
            ],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(3, $sebagian->documents()->count());
        Storage::disk('local')->assertMissing($oldKtpPath);
        Storage::disk('local')->assertExists($ijazahDoc->fresh()->path);
        Storage::disk('local')->assertExists($ktpDoc->fresh()->path);
        Storage::disk('local')->assertExists($sebagian->documents()->where('type', 'pkh')->firstOrFail()->path);

        // 4. File berbahaya di form siswa tetap ditolak
        $php = UploadedFile::fake()->createWithContent('evil.php', '<?php echo 1;');
        $this->post('/siswa', $this->payload([
            'nama' => 'File Bahaya',
            'nisn' => '1234567892',
            'nik' => '3201234567890003',
            'documents' => ['kk' => $php],
        ]))->assertSessionHasErrors('documents.kk');
    }
}